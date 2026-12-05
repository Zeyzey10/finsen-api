<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

/** Inscription, connexion et gestion du jeton JWT. */
class AuthController extends Controller
{
    /** Inscription d'un client (les deux écrans "identifiants" et "identité" envoient tout en une fois). */
    public function register(Request $request): JsonResponse
    {
        $donnees = $request->validate([
            'prenom' => 'required|string|max:50',
            'nom' => 'required|string|max:50',
            'email' => 'required|email|max:100|unique:users,email',
            'telephone' => 'required|string|max:20|unique:users,telephone',
            'mot_de_passe' => ['required', 'string', Password::min(8)->letters()->numbers()],
            'date_naissance' => 'required|date|before:today',
            'numero_cni' => 'required|string|max:20|unique:clients,numero_cni',
            'adresse' => 'required|string|max:150',
            'langue' => 'nullable|in:fr,en,wo',
            'biometrie_activee' => 'nullable|boolean',
        ]);

        $user = DB::transaction(function () use ($donnees) {
            $user = User::create([
                'prenom' => $donnees['prenom'],
                'nom' => $donnees['nom'],
                'email' => $donnees['email'],
                'telephone' => $donnees['telephone'],
                'mot_de_passe' => $donnees['mot_de_passe'], // haché automatiquement (cast "hashed")
                'date_naissance' => $donnees['date_naissance'],
                'langue' => $donnees['langue'] ?? 'fr',
                'biometrie_activee' => $donnees['biometrie_activee'] ?? false,
                'type' => 'client',
            ]);

            Client::create([
                'user_id' => $user->id,
                'numero_cni' => $donnees['numero_cni'],
                'adresse' => $donnees['adresse'],
            ]);

            return $user;
        });

        return $this->reponseJeton(auth()->login($user), 201);
    }

    public function login(Request $request): JsonResponse
    {
        $identifiants = $request->validate([
            'email' => 'required|email',
            'mot_de_passe' => 'required|string',
        ]);

        $jeton = auth()->attempt([
            'email' => $identifiants['email'],
            'password' => $identifiants['mot_de_passe'],
        ]);

        if (! $jeton) {
            return response()->json(['message' => 'Adresse e-mail ou mot de passe incorrect.'], 401);
        }

        $user = auth()->user();
        if ($user->client && ! $user->client->estActif()) {
            auth()->logout();

            return response()->json(['message' => 'Votre compte est suspendu. Contactez le support.'], 403);
        }
        if ($user->admin) {
            $user->admin->update(['derniere_connexion' => now()]);
        }

        return $this->reponseJeton($jeton);
    }

    /** Profil de l'utilisateur connecté. */
    public function me(): JsonResponse
    {
        return response()->json($this->profil(auth()->user()));
    }

    /**
     * Renouvelle le jeton. L'application l'appelle aussi après une authentification
     * biométrique réussie : l'empreinte est vérifiée sur le téléphone, jamais sur le serveur.
     */
    public function refresh(): JsonResponse
    {
        return $this->reponseJeton(auth()->refresh());
    }

    public function logout(): JsonResponse
    {
        auth()->logout();

        return response()->json(['message' => 'Déconnexion réussie.']);
    }

    /** Enregistre le jeton FCM du téléphone pour recevoir les notifications push. */
    public function fcmToken(Request $request): JsonResponse
    {
        $request->validate(['fcm_token' => 'required|string|max:255']);
        auth()->user()->update(['fcm_token' => $request->fcm_token]);

        return response()->json(['message' => 'Jeton enregistré.']);
    }

    private function reponseJeton(string $jeton, int $code = 200): JsonResponse
    {
        return response()->json([
            'access_token' => $jeton,
            'token_type' => 'bearer',
            'expires_in' => auth()->factory()->getTTL() * 60,
            'utilisateur' => $this->profil(auth()->user()),
        ], $code);
    }

    public static function profil(User $user): array
    {
        $user->loadMissing('client', 'admin');

        return array_filter([
            'id' => $user->id,
            'type' => $user->type,
            'prenom' => $user->prenom,
            'nom' => $user->nom,
            'email' => $user->email,
            'telephone' => $user->telephone,
            'date_naissance' => $user->date_naissance?->format('Y-m-d'),
            'langue' => $user->langue,
            'biometrie_activee' => $user->biometrie_activee,
            'client' => $user->client?->only(['id', 'numero_cni', 'adresse', 'statut']),
            'admin' => $user->admin?->only(['id', 'role', 'niveau_acces']),
        ], fn ($v) => $v !== null);
    }
}
