<?php

namespace App\Http\Controllers;

use App\Models\Pret;
use App\Services\PretService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Simulation de prêt (perspective d'évolution, déjà modélisée et maquettée). */
class PretController extends Controller
{
    public function __construct(private PretService $prets)
    {
    }

    /** Calcule la mensualité et le tableau d'amortissement ; enregistre si "enregistrer" vaut vrai. */
    public function simuler(Request $request): JsonResponse
    {
        $donnees = $request->validate([
            'montant_demande' => 'required|numeric|min:10000|max:9999999999',
            'duree_mois' => 'required|integer|between:1,360',
            'taux_interet' => 'required|numeric|between:0,99.99',
            'enregistrer' => 'nullable|boolean',
        ]);

        $resultat = $this->prets->simuler($donnees['montant_demande'], $donnees['duree_mois'], $donnees['taux_interet']);

        if ($donnees['enregistrer'] ?? false) {
            $pret = Pret::create(collect($resultat)->except('total_interets')->all() + [
                'client_id' => $this->client()->id,
                'date_simulation' => now(),
            ]);
            $resultat['id'] = $pret->id;
        }

        $resultat['amortissement'] = $this->prets->amortissement(
            $donnees['montant_demande'], $donnees['duree_mois'], $donnees['taux_interet']
        );

        return response()->json($resultat, isset($resultat['id']) ? 201 : 200);
    }

    public function index(): JsonResponse
    {
        return response()->json(
            Pret::where('client_id', $this->client()->id)->orderByDesc('date_simulation')->get()
        );
    }

    public function amortissement(Pret $pret): JsonResponse
    {
        abort_if((int) $pret->client_id !== (int) $this->client()->id, 404, 'Simulation introuvable.');

        return response()->json([
            'pret' => $pret,
            'amortissement' => $this->prets->amortissement($pret->montant_demande, $pret->duree_mois, $pret->taux_interet),
        ]);
    }

    public function destroy(Pret $pret): JsonResponse
    {
        abort_if((int) $pret->client_id !== (int) $this->client()->id, 404, 'Simulation introuvable.');
        $pret->delete();

        return response()->json(['message' => 'Simulation supprimée.']);
    }
}
