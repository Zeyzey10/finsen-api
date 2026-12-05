<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Notification;

/** Enregistre une notification et l'envoie sur le téléphone du client. */
class NotificationService
{
    public function __construct(private FcmService $fcm)
    {
    }

    public function envoyer(Client $client, string $type, string $titre, string $message): Notification
    {
        $notification = Notification::create([
            'client_id' => $client->id,
            'type' => $type,
            'message' => $message,
            'date_envoi' => now(),
            'lu' => false,
        ]);

        $this->fcm->envoyer($client->user->fcm_token, $titre, $message, ['type' => $type]);

        return $notification;
    }

    public static function montant(float $valeur): string
    {
        return number_format($valeur, 0, ',', ' ').' F';
    }
}
