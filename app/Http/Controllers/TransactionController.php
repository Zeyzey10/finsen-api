<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\BudgetService;
use App\Services\NotificationService;
use App\Services\SoldeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Saisie manuelle des opérations, historique filtré, détail et annulation. */
class TransactionController extends Controller
{
    public function __construct(
        private SoldeService $soldes,
        private BudgetService $budgets,
        private NotificationService $notifications,
    ) {
    }

    /** Historique avec filtres : période, sens, nature, provenance, catégorie, recherche. */
    public function index(Request $request): JsonResponse
    {
        $filtres = $request->validate([
            'du' => 'nullable|date',
            'au' => 'nullable|date|after_or_equal:du',
            'sens' => 'nullable|in:entree,sortie',
            'nature' => ['nullable', Rule::in(config('finsen.natures'))],
            'provenance' => ['nullable', Rule::in(config('finsen.provenances'))],
            'categorie' => 'nullable|string|max:50',
            'statut' => 'nullable|in:validee,annulee',
            'recherche' => 'nullable|string|max:100',
            'par_page' => 'nullable|integer|min:1|max:100',
        ]);

        $requete = Transaction::where('client_id', $this->client()->id)
            ->when($filtres['du'] ?? null, fn ($q, $d) => $q->whereDate('date_transaction', '>=', $d))
            ->when($filtres['au'] ?? null, fn ($q, $d) => $q->whereDate('date_transaction', '<=', $d))
            ->when($filtres['sens'] ?? null, fn ($q, $v) => $q->where('sens', $v))
            ->when($filtres['nature'] ?? null, fn ($q, $v) => $q->where('nature', $v))
            ->when($filtres['provenance'] ?? null, fn ($q, $v) => $q->where('provenance', $v))
            ->when($filtres['categorie'] ?? null, fn ($q, $v) => $q->where('categorie', $v))
            ->when($filtres['statut'] ?? null, fn ($q, $v) => $q->where('statut', $v))
            ->when($filtres['recherche'] ?? null, function ($q, $mot) {
                $q->where(fn ($w) => $w->where('nom_beneficiaire', 'like', "%$mot%")
                    ->orWhere('description', 'like', "%$mot%"));
            })
            ->orderByDesc('date_transaction')
            ->orderByDesc('id');

        return response()->json($requete->paginate($filtres['par_page'] ?? 20));
    }

    /** Enregistrement d'un dépôt, d'un retrait, d'un paiement ou d'un transfert. */
    public function store(Request $request): JsonResponse
    {
        $donnees = $request->validate([
            'sens' => 'required|in:entree,sortie',
            'nature' => ['required', Rule::in(['depot', 'retrait', 'transfert', 'paiement'])],
            'provenance' => ['required', Rule::in(config('finsen.provenances'))],
            'montant' => 'required|numeric|gt:0|max:9999999999',
            'date_transaction' => 'nullable|date|before_or_equal:now',
            'categorie' => 'required_if:sens,sortie|nullable|string|max:50',
            'description' => 'nullable|string|max:255',
            'nom_beneficiaire' => 'nullable|string|max:100',
        ]);

        $client = $this->client();

        // On n'enregistre pas une sortie plus grande que le solde de la provenance.
        if ($donnees['sens'] === 'sortie' && $donnees['montant'] > $this->soldes->soldeDe($client, $donnees['provenance'])) {
            return response()->json(['message' => 'Solde insuffisant sur cette provenance.'], 422);
        }

        $donnees['date_transaction'] = $donnees['date_transaction'] ?? now();
        $transaction = Transaction::create($donnees + ['client_id' => $client->id, 'statut' => 'validee']);

        $signe = $transaction->sens === 'entree' ? '+' : '-';
        $this->notifications->envoyer($client, 'info', 'Opération enregistrée',
            ucfirst($transaction->nature).' de '.NotificationService::montant($transaction->montant)
            ." ({$signe}) sur ".$this->libelle($transaction->provenance).'.');

        $budget = $this->budgets->verifierApresSortie($transaction);

        return response()->json([
            'transaction' => $transaction,
            'budget' => $budget?->versApi(),
            'solde_global' => $this->soldes->global($client),
        ], 201);
    }

    public function show(Transaction $transaction): JsonResponse
    {
        $this->verifierProprietaire($transaction);

        return response()->json($transaction);
    }

    /** Correction d'une opération (description, catégorie, bénéficiaire). Les montants ne changent pas. */
    public function update(Request $request, Transaction $transaction): JsonResponse
    {
        $this->verifierProprietaire($transaction);
        $donnees = $request->validate([
            'categorie' => 'sometimes|nullable|string|max:50',
            'description' => 'sometimes|nullable|string|max:255',
            'nom_beneficiaire' => 'sometimes|nullable|string|max:100',
        ]);
        $transaction->update($donnees);

        return response()->json($transaction);
    }

    /** Annulation : l'opération reste dans l'historique mais ne compte plus dans les soldes. */
    public function annuler(Transaction $transaction): JsonResponse
    {
        $this->verifierProprietaire($transaction);

        if ($transaction->statut === 'annulee') {
            return response()->json(['message' => 'Opération déjà annulée.'], 422);
        }

        DB::transaction(function () use ($transaction) {
            $requete = $transaction->reference_virement
                ? Transaction::where('reference_virement', $transaction->reference_virement)
                : Transaction::whereKey($transaction->id);
            $requete->update(['statut' => 'annulee']);
        });

        return response()->json([
            'message' => 'Opération annulée.',
            'solde_global' => $this->soldes->global($this->client()),
        ]);
    }

    /** Virement entre deux comptes du client : une sortie et une entrée liées. */
    public function virement(Request $request): JsonResponse
    {
        $donnees = $request->validate([
            'depuis' => ['required', Rule::in(config('finsen.provenances'))],
            'vers' => ['required', 'different:depuis', Rule::in(config('finsen.provenances'))],
            'montant' => 'required|numeric|gt:0|max:9999999999',
            'date_transaction' => 'nullable|date|before_or_equal:now',
            'description' => 'nullable|string|max:255',
        ]);

        $client = $this->client();
        if ($donnees['montant'] > $this->soldes->soldeDe($client, $donnees['depuis'])) {
            return response()->json(['message' => 'Solde insuffisant sur le compte de départ.'], 422);
        }

        $reference = (string) Str::uuid();
        $commun = [
            'client_id' => $client->id,
            'nature' => 'virement',
            'montant' => $donnees['montant'],
            'date_transaction' => $donnees['date_transaction'] ?? now(),
            'description' => $donnees['description'] ?? null,
            'statut' => 'validee',
            'reference_virement' => $reference,
        ];

        [$sortie, $entree] = DB::transaction(fn () => [
            Transaction::create($commun + ['sens' => 'sortie', 'provenance' => $donnees['depuis']]),
            Transaction::create($commun + ['sens' => 'entree', 'provenance' => $donnees['vers']]),
        ]);

        $this->notifications->envoyer($client, 'info', 'Virement enregistré',
            'Virement de '.NotificationService::montant($donnees['montant']).' de '
            .$this->libelle($donnees['depuis']).' vers '.$this->libelle($donnees['vers']).'.');

        return response()->json([
            'sortie' => $sortie,
            'entree' => $entree,
            'soldes' => $this->soldes->parProvenance($client),
        ], 201);
    }

    private function verifierProprietaire(Transaction $transaction): void
    {
        abort_if((int) $transaction->client_id !== (int) $this->client()->id, 404, 'Opération introuvable.');
    }

    private function libelle(string $provenance): string
    {
        return [
            'banque' => 'Banque', 'wave' => 'Wave', 'orange_money' => 'Orange Money',
            'mixx' => 'Mixx by Yas', 'especes' => 'Espèces', 'autre' => 'Autre',
        ][$provenance] ?? $provenance;
    }
}
