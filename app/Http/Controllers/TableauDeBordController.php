<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\Transaction;
use App\Services\SoldeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Données de l'écran d'accueil, du solde par provenance et des statistiques. */
class TableauDeBordController extends Controller
{
    public function __construct(private SoldeService $soldes)
    {
    }

    /** Écran "Tableau de bord" : solde global, soldes par provenance, dernières opérations. */
    public function index(): JsonResponse
    {
        $client = $this->client();
        $parProvenance = $this->soldes->parProvenance($client);

        return response()->json([
            'solde_global' => array_sum($parProvenance),
            'soldes' => $parProvenance,
            'totaux' => $this->soldes->totaux($client),
            'dernieres_operations' => Transaction::where('client_id', $client->id)
                ->orderByDesc('date_transaction')->orderByDesc('id')->limit(5)->get(),
            'notifications_non_lues' => Notification::where('client_id', $client->id)->where('lu', false)->count(),
        ]);
    }

    /** Écran "Solde par provenance". */
    public function soldes(): JsonResponse
    {
        $client = $this->client();
        $parProvenance = $this->soldes->parProvenance($client);
        $global = array_sum($parProvenance);

        $details = collect($parProvenance)->map(fn ($solde, $provenance) => [
            'provenance' => $provenance,
            'solde' => $solde,
            'part' => $global > 0 ? round($solde * 100 / $global) : 0,
        ])->values();

        return response()->json(['solde_global' => $global, 'provenances' => $details]);
    }

    /** Écran "Rapport" : entrées, sorties et dépenses par catégorie pour un mois. */
    public function statistiques(Request $request): JsonResponse
    {
        $donnees = $request->validate([
            'mois' => 'nullable|integer|between:1,12',
            'annee' => 'nullable|integer|min:2000|max:2100',
        ]);
        $mois = $donnees['mois'] ?? now()->month;
        $annee = $donnees['annee'] ?? now()->year;
        $client = $this->client();

        $totaux = $this->soldes->totaux($client, $mois, $annee);

        $parCategorie = Transaction::validees()
            ->where('client_id', $client->id)
            ->where('sens', 'sortie')
            ->where('nature', '!=', 'virement')
            ->whereMonth('date_transaction', $mois)
            ->whereYear('date_transaction', $annee)
            ->selectRaw('categorie, SUM(montant) AS total')
            ->groupBy('categorie')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($ligne) => [
                'categorie' => $ligne->categorie ?? 'Autre',
                'total' => (float) $ligne->total,
                'part' => $totaux['sorties'] > 0 ? round($ligne->total * 100 / $totaux['sorties']) : 0,
            ]);

        return response()->json([
            'mois' => $mois,
            'annee' => $annee,
            'solde_global' => $this->soldes->global($client),
            'entrees' => $totaux['entrees'],
            'sorties' => $totaux['sorties'],
            'depenses_par_categorie' => $parCategorie,
        ]);
    }
}
