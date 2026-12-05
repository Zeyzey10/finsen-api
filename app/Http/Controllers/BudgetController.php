<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Budgets mensuels par catégorie. */
class BudgetController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $donnees = $request->validate([
            'mois' => 'nullable|integer|between:1,12',
            'annee' => 'nullable|integer|min:2000|max:2100',
        ]);
        $mois = $donnees['mois'] ?? now()->month;
        $annee = $donnees['annee'] ?? now()->year;

        $budgets = Budget::where('client_id', $this->client()->id)
            ->where('mois', $mois)->where('annee', $annee)
            ->orderBy('categorie')->get()
            ->map->versApi();

        return response()->json([
            'mois' => $mois,
            'annee' => $annee,
            'total_alloue' => $budgets->sum('montant_alloue'),
            'total_depense' => $budgets->sum('montant_depense'),
            'budgets' => $budgets,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $clientId = $this->client()->id;
        $donnees = $request->validate([
            'categorie' => [
                'required', 'string', 'max:50',
                Rule::unique('budgets')->where(fn ($q) => $q->where('client_id', $clientId)
                    ->where('mois', $request->mois)->where('annee', $request->annee)),
            ],
            'montant_alloue' => 'required|numeric|gt:0',
            'mois' => 'required|integer|between:1,12',
            'annee' => 'required|integer|min:2000|max:2100',
            'alerte_active' => 'nullable|boolean',
        ], ['categorie.unique' => 'Un budget existe déjà pour cette catégorie ce mois-ci.']);

        $budget = Budget::create($donnees + ['client_id' => $clientId, 'alerte_active' => $donnees['alerte_active'] ?? true]);

        return response()->json($budget->versApi(), 201);
    }

    public function update(Request $request, Budget $budget): JsonResponse
    {
        $this->verifierProprietaire($budget);
        $budget->update($request->validate([
            'montant_alloue' => 'sometimes|numeric|gt:0',
            'alerte_active' => 'sometimes|boolean',
        ]));

        return response()->json($budget->versApi());
    }

    public function destroy(Budget $budget): JsonResponse
    {
        $this->verifierProprietaire($budget);
        $budget->delete();

        return response()->json(['message' => 'Budget supprimé.']);
    }

    private function verifierProprietaire(Budget $budget): void
    {
        abort_if((int) $budget->client_id !== (int) $this->client()->id, 404, 'Budget introuvable.');
    }
}
