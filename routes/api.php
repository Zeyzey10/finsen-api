<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PretController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\TableauDeBordController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

/*
| API REST de FinSen. Toutes les routes commencent par /api.
| Les routes protégées attendent l'en-tête : Authorization: Bearer <jeton JWT>
*/

// ---- Authentification (publique, limitée à 10 essais par minute)
Route::prefix('auth')->middleware('throttle:10,1')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});

Route::middleware('auth:api')->group(function () {

    // ---- Session et profil (client et administrateur)
    Route::prefix('auth')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('refresh', [AuthController::class, 'refresh']);
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('fcm-token', [AuthController::class, 'fcmToken']);
    });

    Route::put('profil', [ProfilController::class, 'update']);
    Route::put('profil/mot-de-passe', [ProfilController::class, 'changerMotDePasse']);
    Route::put('profil/preferences', [ProfilController::class, 'preferences']);

    // ---- Espace client
    Route::middleware('client')->group(function () {
        Route::delete('profil', [ProfilController::class, 'destroy']);

        Route::get('tableau-de-bord', [TableauDeBordController::class, 'index']);
        Route::get('soldes', [TableauDeBordController::class, 'soldes']);
        Route::get('statistiques', [TableauDeBordController::class, 'statistiques']);

        Route::get('transactions', [TransactionController::class, 'index']);
        Route::post('transactions', [TransactionController::class, 'store']);
        Route::get('transactions/{transaction}', [TransactionController::class, 'show']);
        Route::put('transactions/{transaction}', [TransactionController::class, 'update']);
        Route::post('transactions/{transaction}/annuler', [TransactionController::class, 'annuler']);
        Route::post('virements', [TransactionController::class, 'virement']);

        Route::get('budgets', [BudgetController::class, 'index']);
        Route::post('budgets', [BudgetController::class, 'store']);
        Route::put('budgets/{budget}', [BudgetController::class, 'update']);
        Route::delete('budgets/{budget}', [BudgetController::class, 'destroy']);

        Route::get('notifications', [NotificationController::class, 'index']);
        Route::put('notifications/tout-lu', [NotificationController::class, 'toutMarquerLu']);
        Route::put('notifications/{notification}/lu', [NotificationController::class, 'marquerLue']);

        // Perspective d'évolution : simulation de prêt
        Route::post('prets/simuler', [PretController::class, 'simuler']);
        Route::get('prets', [PretController::class, 'index']);
        Route::get('prets/{pret}/amortissement', [PretController::class, 'amortissement']);
        Route::delete('prets/{pret}', [PretController::class, 'destroy']);
    });

    // ---- Espace administrateur
    Route::prefix('admin')->middleware('admin')->group(function () {
        Route::get('supervision', [AdminController::class, 'supervision']);
        Route::get('utilisateurs', [AdminController::class, 'utilisateurs']);
        Route::put('utilisateurs/{client}/statut', [AdminController::class, 'changerStatut']);
        Route::delete('utilisateurs/{client}', [AdminController::class, 'supprimer']);
        Route::get('transactions', [AdminController::class, 'transactions']);
    });
});
