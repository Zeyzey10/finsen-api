<?php

// Paramètres propres à FinSen.
return [

    // Provenances possibles d'une opération (dictionnaire de données, classe Transaction).
    'provenances' => ['banque', 'wave', 'orange_money', 'mixx', 'especes', 'autre'],

    'natures' => ['depot', 'retrait', 'virement', 'transfert', 'paiement'],

    'categories' => ['Alimentation', 'Transport', 'Factures', 'Santé', 'Logement', 'Scolarité', 'Loisirs', 'Autre'],

    // Firebase Cloud Messaging (API HTTP v1). Laisser vide pour désactiver l'envoi push.
    'fcm' => [
        'project_id' => env('FCM_PROJECT_ID'),
        // chemin du fichier JSON du compte de service, relatif à la racine du projet
        'credentials' => env('FCM_CREDENTIALS') ? base_path(env('FCM_CREDENTIALS')) : null,
    ],

];
