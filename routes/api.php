<?php

use App\Http\Controllers\Api;
use Illuminate\Support\Facades\Route;

// API de l'application mobile des parents. Toutes les adresses commencent par /api.
// Authentification par jeton Sanctum : en-tête "Authorization: Bearer <jeton>".

Route::post('connexion', [Api\AuthController::class, 'connexion'])->middleware('throttle:5,1');

Route::middleware(['auth:sanctum', 'role:parent'])->group(function () {
    Route::post('deconnexion', [Api\AuthController::class, 'deconnexion']);
    Route::get('moi', [Api\MoiController::class, 'show']);
    Route::put('moi', [Api\MoiController::class, 'update']);

    Route::get('enfants', [Api\EnfantController::class, 'index']);
    Route::get('enfants/{eleve}/resume', [Api\EnfantController::class, 'resume']);
    Route::get('enfants/{eleve}/notes', [Api\EnfantController::class, 'notes']);
    Route::get('enfants/{eleve}/absences', [Api\EnfantController::class, 'absences']);
    Route::get('enfants/{eleve}/interlocuteurs', [Api\EnfantController::class, 'interlocuteurs']);
    Route::post('absences/{absence}/justification', [Api\JustificationController::class, 'store']);

    Route::get('notifications', [Api\NotificationController::class, 'index']);
    Route::post('notifications/lues', [Api\NotificationController::class, 'marquerLues']);
    Route::get('annonces', [Api\NotificationController::class, 'annonces']);

    Route::get('conversations', [Api\MessageController::class, 'index']);
    Route::post('conversations', [Api\MessageController::class, 'store']);
    Route::get('conversations/{conversation}', [Api\MessageController::class, 'show']);
    Route::post('conversations/{conversation}/messages', [Api\MessageController::class, 'repondre']);
});
