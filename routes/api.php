<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PowerUpController;
use App\Http\Controllers\CoinShopController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Routes publiques (sans authentification)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Routes protégées (avec authentification Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/daily-bonus', [AuthController::class, 'claimDailyBonus']);

    // Power-ups routes
    Route::get('/power-ups', [PowerUpController::class, 'index']);
    Route::get('/power-ups/inventory', [PowerUpController::class, 'inventory']);
    Route::post('/power-ups/{id}/purchase', [PowerUpController::class, 'purchase']);
});
