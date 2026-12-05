<?php

namespace App\Http\Controllers;

use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Profil, mot de passe, préférences et suppression du compte. */
class ProfilController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        $donnees = $request->validate([
            'prenom' => 'sometimes|string|max:50',
            'nom' => 'sometimes|string|max:50',
            'email' => ['sometimes', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user->id)],
            'telephone' => ['sometimes', 'string', 'max:20', Rule::unique('users', 'telephone')->ignore($user->id)],
            'adresse' => 'sometimes|string|max:150',
        ]);

        $user->update(collect($donnees)->except('adresse')->all());
        if (isset($donnees['adresse']) && $user->client) {
            $user->client->update(['adresse' => $donnees['adresse']]);
        }

        return response()->json(AuthController::profil($user->fresh()));
    }

    /** Opération sensible : l'ancien mot de passe est redemandé. */
    public function changerMotDePasse(Request $request, NotificationService $notifications): JsonResponse
    {
        $request->validate([
            'ancien_mot_de_passe' => 'required|string',
            'nouveau_mot_de_passe' => ['required', 'string', 'different:ancien_mot_de_passe', Password::min(8)->letters()->numbers()],
        ]);

        $user = $request->user();
        if (! Hash::check($request->ancien_mot_de_passe, $user->mot_de_passe)) {
            return response()->json(['message' => 'L\'ancien mot de passe est incorrect.'], 422);
        }

        $user->update(['mot_de_passe' => $request->nouveau_mot_de_passe]);
        if ($user->client) {
            $notifications->envoyer($user->client, 'securite', 'Sécurité', 'Votre mot de passe a été modifié.');
        }

        return response()->json(['message' => 'Mot de passe modifié.']);
    }

    public function preferences(Request $request): JsonResponse
    {
        $donnees = $request->validate([
            'langue' => 'sometimes|in:fr,en,wo',
            'biometrie_activee' => 'sometimes|boolean',
        ]);
        $request->user()->update($donnees);

        return response()->json(AuthController::profil($request->user()->fresh()));
    }

    /** Suppression du compte : opération sensible, le mot de passe est redemandé. */
    public function destroy(Request $request): JsonResponse
    {
        $request->validate(['mot_de_passe' => 'required|string']);
        $user = $request->user();

        if (! Hash::check($request->mot_de_passe, $user->mot_de_passe)) {
            return response()->json(['message' => 'Mot de passe incorrect.'], 422);
        }

        auth()->logout();
        $user->delete(); // les données du client sont supprimées en cascade

        return response()->json(['message' => 'Compte supprimé.']);
    }
}
