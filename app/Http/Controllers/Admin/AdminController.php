<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Transaction;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Interfaces d'administration : supervision, comptes utilisateurs, transactions. */
class AdminController extends Controller
{
    /** Écran "Supervision" : chiffres clés et dernières transactions. */
    public function supervision(): JsonResponse
    {
        return response()->json([
            'utilisateurs_actifs' => Client::where('statut', 'actif')->count(),
            'utilisateurs_total' => Client::count(),
            'comptes_suspendus' => Client::where('statut', 'suspendu')->count(),
            'operations_du_jour' => Transaction::whereDate('date_transaction', today())->count(),
            'operations_annulees_du_jour' => Transaction::whereDate('date_transaction', today())->where('statut', 'annulee')->count(),
            'dernieres_transactions' => Transaction::with('client.user:id,prenom,nom,email')
                ->orderByDesc('date_transaction')->limit(10)->get(),
        ]);
    }

    /** Écran "Utilisateurs" : liste filtrable par statut, avec recherche. */
    public function utilisateurs(Request $request): JsonResponse
    {
        $filtres = $request->validate([
            'statut' => 'nullable|in:actif,suspendu',
            'recherche' => 'nullable|string|max:100',
        ]);

        $clients = Client::with('user:id,prenom,nom,email,telephone,biometrie_activee,created_at')
            ->withCount('transactions')
            ->when($filtres['statut'] ?? null, fn ($q, $s) => $q->where('statut', $s))
            ->when($filtres['recherche'] ?? null, function ($q, $mot) {
                $q->whereHas('user', fn ($u) => $u->where(fn ($w) => $w->where('nom', 'like', "%$mot%")
                    ->orWhere('prenom', 'like', "%$mot%")
                    ->orWhere('email', 'like', "%$mot%")
                    ->orWhere('telephone', 'like', "%$mot%")));
            })
            ->orderByDesc('id')
            ->paginate(20);

        return response()->json($clients);
    }

    /** Activer ou suspendre (bloquer) un compte client. */
    public function changerStatut(Request $request, Client $client, NotificationService $notifications): JsonResponse
    {
        $statut = $request->validate(['statut' => 'required|in:actif,suspendu'])['statut'];
        $client->update(['statut' => $statut]);

        $notifications->envoyer($client, 'securite', 'Compte FinSen',
            $statut === 'actif' ? 'Votre compte a été activé.' : 'Votre compte a été suspendu par l\'administrateur.');

        return response()->json($client->load('user'));
    }

    public function supprimer(Client $client): JsonResponse
    {
        $client->user->delete();

        return response()->json(['message' => 'Compte supprimé.']);
    }

    /** Écran "Transactions" : toutes les opérations, filtrables. */
    public function transactions(Request $request): JsonResponse
    {
        $filtres = $request->validate([
            'statut' => 'nullable|in:validee,annulee',
            'client_id' => 'nullable|integer|exists:clients,id',
            'du' => 'nullable|date',
            'au' => 'nullable|date',
        ]);

        return response()->json(
            Transaction::with('client.user:id,prenom,nom')
                ->when($filtres['statut'] ?? null, fn ($q, $s) => $q->where('statut', $s))
                ->when($filtres['client_id'] ?? null, fn ($q, $c) => $q->where('client_id', $c))
                ->when($filtres['du'] ?? null, fn ($q, $d) => $q->whereDate('date_transaction', '>=', $d))
                ->when($filtres['au'] ?? null, fn ($q, $d) => $q->whereDate('date_transaction', '<=', $d))
                ->orderByDesc('date_transaction')
                ->paginate(30)
        );
    }
}
