<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UtilisateurController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1');

Route::middleware(['auth:sanctum', 'compte.actif'])->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    Route::middleware('permission:utilisateurs.gerer')
        ->prefix('utilisateurs')
        ->group(function () {
            Route::get('/', [UtilisateurController::class, 'index']);
            Route::post('/', [UtilisateurController::class, 'store']);
            Route::get('/{utilisateur}', [UtilisateurController::class, 'show']);
            Route::put('/{utilisateur}', [UtilisateurController::class, 'update']);
            Route::patch('/{utilisateur}/activation', [UtilisateurController::class, 'activation']);
        });
});