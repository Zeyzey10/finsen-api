<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Envoi des notifications push avec Firebase Cloud Messaging (API HTTP v1).
 * Si FCM n'est pas configuré (.env), l'envoi est simplement ignoré :
 * la notification reste visible dans l'application.
 */
class FcmService
{
    public function envoyer(?string $jeton, string $titre, string $corps, array $donnees = []): bool
    {
        $projet = config('finsen.fcm.project_id');
        $fichier = config('finsen.fcm.credentials');

        if (! $jeton || ! $projet || ! $fichier || ! is_file($fichier)) {
            return false;
        }

        try {
            $reponse = Http::withToken($this->jetonAcces($fichier))
                ->post("https://fcm.googleapis.com/v1/projects/{$projet}/messages:send", [
                    'message' => [
                        'token' => $jeton,
                        'notification' => ['title' => $titre, 'body' => $corps],
                        'data' => array_map('strval', $donnees),
                    ],
                ]);

            return $reponse->successful();
        } catch (\Throwable $e) {
            Log::warning('Envoi FCM impossible : '.$e->getMessage());

            return false;
        }
    }

    /** Jeton OAuth2 de Google obtenu avec le compte de service, gardé 50 minutes en cache. */
    private function jetonAcces(string $fichier): string
    {
        return Cache::remember('fcm_access_token', 3000, function () use ($fichier) {
            $compte = json_decode(file_get_contents($fichier), true);
            $maintenant = time();

            $entete = $this->base64url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $contenu = $this->base64url(json_encode([
                'iss' => $compte['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $maintenant,
                'exp' => $maintenant + 3600,
            ]));

            openssl_sign("$entete.$contenu", $signature, $compte['private_key'], 'sha256WithRSAEncryption');
            $assertion = "$entete.$contenu.".$this->base64url($signature);

            return Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $assertion,
            ])->throw()->json('access_token');
        });
    }

    private function base64url(string $donnees): string
    {
        return rtrim(strtr(base64_encode($donnees), '+/', '-_'), '=');
    }
}
