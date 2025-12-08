<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GameRoomController;
use App\Http\Controllers\PowerUpController;
use App\Http\Controllers\CoinShopController;
use App\Http\Controllers\PaymentCallbackController;
use App\Http\Controllers\JackpotController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\SettingsController;

Route::get('/', function () {
    return view('welcome');
});

// Routes d'authentification
Route::post('/register', [AuthController::class, 'webRegister'])->name('register');
Route::post('/login', [AuthController::class, 'webLogin'])->name('login');
Route::post('/logout', [AuthController::class, 'webLogout'])->name('logout')->middleware('auth');
Route::get('/me', [AuthController::class, 'webMe'])->middleware('auth');
Route::post('/daily-bonus', [AuthController::class, 'webClaimDailyBonus'])->middleware('auth');

// Routes Game Rooms
Route::middleware('auth')->group(function () {
    Route::get('/rooms', [GameRoomController::class, 'index']);
    Route::get('/rooms/active', [GameRoomController::class, 'getActiveRoom']);
    Route::post('/rooms', [GameRoomController::class, 'store']);
    Route::get('/rooms/{id}', [GameRoomController::class, 'show']);
    Route::post('/rooms/{id}/join', [GameRoomController::class, 'join']);
    Route::post('/rooms/{id}/leave', [GameRoomController::class, 'leave']);
    Route::post('/rooms/{id}/move', [GameRoomController::class, 'makeMove']);
    Route::post('/rooms/{id}/heartbeat', [GameRoomController::class, 'heartbeat']);

    // Jackpot routes
    Route::get('/jackpot/room/{id}', function($id) {
        return view('jackpot-room', ['roomId' => $id]);
    })->name('jackpot.room');
    Route::post('/jackpot/join-queue', [JackpotController::class, 'joinQueue']);
    Route::get('/jackpot/check-match', [JackpotController::class, 'checkMatch']);
    Route::post('/jackpot/leave-queue', [JackpotController::class, 'leaveQueue']);
    Route::post('/jackpot/queue/heartbeat', [JackpotController::class, 'queueHeartbeat']);
    Route::get('/jackpot/current', [JackpotController::class, 'getCurrentJackpot']);
    Route::get('/jackpot/leaderboard', [JackpotController::class, 'getLeaderboard']);
    Route::get('/jackpot/room-data/{id}', [JackpotController::class, 'getRoom']);
    Route::post('/jackpot/room/{id}/move', [JackpotController::class, 'makeMove']);
    Route::get('/jackpot/room/{id}/check-activity', [JackpotController::class, 'checkPlayerActivity']);

    // Power-ups routes (web)
    Route::get('/api/power-ups', [PowerUpController::class, 'index']);
    Route::get('/api/power-ups/inventory', [PowerUpController::class, 'inventory']);
    Route::post('/api/power-ups/{id}/purchase', [PowerUpController::class, 'purchase']);
    Route::post('/api/power-ups/{id}/use', [PowerUpController::class, 'use']);

    // Coin shop routes (web avec auth session) - SANS préfixe /api/ pour garantir les sessions
    Route::get('/coin-shop', [CoinShopController::class, 'index']);
    Route::post('/coin-shop/purchase', [CoinShopController::class, 'purchase']);
    Route::post('/coin-shop/create-payment-intent', [CoinShopController::class, 'createPaymentIntent']);
    Route::post('/coin-shop/confirm-payment', [CoinShopController::class, 'confirmPayment']);
});

// Route publique pour la config Stripe (la clé publishable est publique par nature)
Route::get('/stripe/config', [CoinShopController::class, 'getStripeConfig']);

// Routes de callback pour les paiements (publiques car appelées par providers externes)
Route::get('/payment/stripe/callback/{reference_id}', [PaymentCallbackController::class, 'stripeCallback'])->name('payment.stripe.callback');
Route::post('/payment/stripe/webhook', [PaymentCallbackController::class, 'stripeWebhook'])->name('payment.stripe.webhook');
Route::get('/payment/moncash/callback/{reference_id}', [PaymentCallbackController::class, 'monCashCallback'])->name('payment.moncash.callback');
Route::get('/payment/cancelled/{reference_id}', [PaymentCallbackController::class, 'cancelled'])->name('payment.cancelled');

// Routes admin
Route::prefix('admin')->group(function () {
    // Authentification admin (publiques)
    Route::get('/login', [AdminAuthController::class, 'showLoginForm'])->name('admin.login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('admin.login.post');
    Route::get('/check', [AdminAuthController::class, 'check'])->name('admin.check');

    // Routes protégées admin
    Route::middleware('admin')->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/dashboard/payment-stats', [DashboardController::class, 'paymentStats'])->name('admin.dashboard.payment-stats');

        // Settings
        Route::get('/settings', [SettingsController::class, 'index'])->name('admin.settings');
        Route::get('/settings/{group}', [SettingsController::class, 'getGroup'])->name('admin.settings.group');
        Route::put('/settings/{key}', [SettingsController::class, 'update'])->name('admin.settings.update');
        Route::post('/settings/batch', [SettingsController::class, 'updateBatch'])->name('admin.settings.batch');
        Route::post('/settings', [SettingsController::class, 'store'])->name('admin.settings.store');
        Route::delete('/settings/{key}', [SettingsController::class, 'destroy'])->name('admin.settings.destroy');
    });
});
