<?php

declare(strict_types=1);

use App\Http\Controllers\HealthCheckController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;

/*
|--------------------------------------------------------------------------
| WEB ROUTES
|--------------------------------------------------------------------------
|
| All web routes are registered here.
| Routes are organised by module.
| Authentication middleware is applied where required.
|
| Current phase: Phase 1 — Foundation
| Future phases will add routes below their section headers.
|
*/

// =============================================================================
// PUBLIC ROUTES
// =============================================================================

// Welcome / Foundation page
Route::get('/', function () {
    return view('welcome');
})->name('welcome');

// Health Check Routes
Route::prefix('health')->name('health')->group(function () {
    Route::get('/',     [HealthCheckController::class, 'index'])->name('');
    Route::get('/json', [HealthCheckController::class, 'json'])->name('.json');
});

// =============================================================================
// PLACEHOLDER ROUTES — These will be fully implemented in their respective phases
// These prevent the navigation links from throwing errors during development
// =============================================================================

// Phase 11 — Dashboard
Route::get('/dashboard', fn() => view('welcome'))->name('dashboard');

// -------------------------------------------------------------------------
// SETTINGS — Phase 3
// -------------------------------------------------------------------------
Route::prefix('settings')->name('settings.')->group(function () {
    Route::get('/',  [SettingsController::class, 'index'])->name('index');
    Route::put('/',  [SettingsController::class, 'update'])->name('update');
});

// Phase 20 — Audit Logs
Route::get('/audit-logs', [\App\Http\Controllers\AuditLogController::class, 'index'])->name('audit-logs.index');

// Phase 19 — Notifications
Route::get('/notifications', fn() => view('welcome'))->name('notifications.index');

// =============================================================================
// Phase 2 — Authentication (Active)
// =============================================================================
Route::middleware('guest')->group(function () {
    Route::get('/register', [\App\Http\Controllers\Auth\RegisterController::class, 'show'])->name('register');
    Route::post('/register', [\App\Http\Controllers\Auth\RegisterController::class, 'store']);

    Route::get('/login', [\App\Http\Controllers\Auth\LoginController::class, 'show'])->name('login');
    Route::post('/login', [\App\Http\Controllers\Auth\LoginController::class, 'store'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [\App\Http\Controllers\Auth\LogoutController::class, 'destroy'])->name('logout');
});

// =============================================================================
// PHASE 2 — PASSWORD RESET & EMAIL VERIFICATION ROUTES
// =============================================================================

Route::middleware('guest')->group(function () {
    // Forgot Password
    Route::get('/forgot-password', [\App\Http\Controllers\Auth\ForgotPasswordController::class, 'show'])->name('password.request');
    Route::post('/forgot-password', [\App\Http\Controllers\Auth\ForgotPasswordController::class, 'store'])->name('password.email');

    // Reset Password
    Route::get('/reset-password/{token}', [\App\Http\Controllers\Auth\ResetPasswordController::class, 'show'])->name('password.reset');
    Route::post('/reset-password', [\App\Http\Controllers\Auth\ResetPasswordController::class, 'store'])->name('password.store');
});

Route::middleware('auth')->group(function () {
    // Email Verification
    Route::get('/verify-email', [\App\Http\Controllers\Auth\EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/verify-email/{id}/{hash}', [\App\Http\Controllers\Auth\EmailVerificationController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [\App\Http\Controllers\Auth\EmailVerificationController::class, 'resend'])->middleware('throttle:6,1')->name('verification.send');
});

// =============================================================================
// PHASE 3 — PROFILE & SETTINGS ROUTES (ACTIVE)
// =============================================================================
Route::middleware(['auth', 'verified'])->group(function () {
    // Profile
    Route::get('/profile', [\App\Http\Controllers\ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [\App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/avatar', [\App\Http\Controllers\ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::delete('/profile/avatar', [\App\Http\Controllers\ProfileController::class, 'removeAvatar'])->name('profile.avatar.destroy');
    Route::put('/profile/password', [\App\Http\Controllers\ProfileController::class, 'changePassword'])->name('profile.password.update');

    // Settings
    Route::get('/settings', [\App\Http\Controllers\SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [\App\Http\Controllers\SettingsController::class, 'update'])->name('settings.update');
});


use App\Http\Controllers\BrokerController;

// ── Authenticated Routes ─────────────────────────────────────────────────────
Route::middleware(['auth', 'verified'])->group(function (): void {

    // Broker Integrations
    Route::prefix('brokers')->name('brokers.')->group(function (): void {
        Route::get('/',           [BrokerController::class, 'index'])->name('index');
        Route::get('/{identifier}', [BrokerController::class, 'show'])->name('show');
    });

});


use App\Http\Controllers\StrategyController;

Route::middleware(['auth', 'verified'])->group(function (): void {

    // Strategy Engine
    Route::prefix('strategies')->name('strategies.')->group(function (): void {
        Route::get('/',               [StrategyController::class, 'index'])->name('index');
        Route::get('/{identifier}',   [StrategyController::class, 'show'])->name('show');
    });

});


use App\Http\Controllers\TradingAccountController;

Route::middleware(['auth', 'verified'])->group(function (): void {

    // Trading Accounts
    Route::prefix('trading-accounts')->name('trading-accounts.')->group(function (): void {
        Route::get('/',                    [TradingAccountController::class, 'index'])->name('index');
        Route::get('/create',              [TradingAccountController::class, 'create'])->name('create');
        Route::post('/',                   [TradingAccountController::class, 'store'])->name('store');
        Route::get('/{id}/edit',           [TradingAccountController::class, 'edit'])->name('edit');
        Route::put('/{id}',                [TradingAccountController::class, 'update'])->name('update');
        Route::delete('/{id}',             [TradingAccountController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/set-active',    [TradingAccountController::class, 'setActive'])->name('set-active');
    });

});


use App\Http\Controllers\TelegramController;

Route::middleware(['auth', 'verified'])->group(function (): void {

    // Telegram Integration
    Route::prefix('telegram')->name('telegram.')->group(function (): void {

        Route::get('/',                                  [TelegramController::class, 'index'])
             ->name('index');

        Route::post('/request-code',                     [TelegramController::class, 'requestCode'])
             ->name('request-code')
             ->middleware('throttle:5,1'); // 5 attempts per minute — prevents OTP spam

        Route::post('/submit-code',                      [TelegramController::class, 'submitCode'])
             ->name('submit-code')
             ->middleware('throttle:10,1');

        Route::post('/disconnect',                       [TelegramController::class, 'disconnect'])
             ->name('disconnect');

        Route::post('/channels/{channelId}/toggle',      [TelegramController::class, 'toggleChannel'])
             ->name('channels.toggle');

        Route::put('/channels/{channelId}/strategy',     [TelegramController::class, 'updateChannelStrategy'])
             ->name('channels.strategy');

    });

});

use App\Http\Controllers\SignalController;

Route::middleware(['auth', 'verified'])->group(function (): void {

    Route::prefix('signals')->name('signals.')->group(function (): void {

        Route::get('/',
            [SignalController::class, 'index']
        )->name('index');

        Route::post('/',
            [SignalController::class, 'store']
        )->name('store')->middleware('throttle:trading');

        Route::post('/{id}/queue',
            [SignalController::class, 'queue']
        )->name('queue')->middleware('throttle:trading');

        Route::post('/{id}/ignore',
            [SignalController::class, 'ignore']
        )->name('ignore');

    });

});


use App\Http\Controllers\TradeController;

Route::middleware(['auth', 'verified'])->group(function (): void {

    Route::prefix('trades')->name('trades.')->group(function (): void {

        Route::get('/',
            [TradeController::class, 'index']
        )->name('index');

        // 👉 THE NEW POLLING ROUTE
        Route::get('/api/active',
            [TradeController::class, 'apiActive']
        )->name('api.active');

        Route::post('/{id}/cancel',
            [TradeController::class, 'cancel']
        )->name('cancel');

    });

});


use App\Http\Controllers\SimulatorController;

Route::middleware(['auth', 'verified'])->group(function (): void {

    Route::prefix('simulator')->name('simulator.')->group(function (): void {

        Route::get('/',
            [SimulatorController::class, 'index']
        )->name('index');

        Route::post('/',
            [SimulatorController::class, 'store']
        )->name('store');

        Route::put('/{id}',
            [SimulatorController::class, 'update']
        )->name('update');

        Route::delete('/{id}',
            [SimulatorController::class, 'destroy']
        )->name('destroy');

        Route::post('/accounts/{accountId}/reset-balance',
            [SimulatorController::class, 'resetBalance']
        )->name('reset-balance');

    });

});

use App\Http\Controllers\MoneyManagementController;

Route::middleware(['auth'])->group(function () {
    Route::prefix('money-management')->name('money-management.')->group(function () {
        Route::get('/',           [MoneyManagementController::class, 'index'])->name('index');
        Route::post('/',          [MoneyManagementController::class, 'store'])->name('store');
        Route::get('/{id}/preview', [MoneyManagementController::class, 'preview'])->name('preview')
             ->where('id', '[0-9]+');
    });
});

use App\Http\Controllers\RiskController;

Route::middleware(['auth'])->group(function () {
    Route::prefix('risk')->name('risk.')->group(function () {
        Route::get('/',                       [RiskController::class, 'index'])->name('index');
        Route::post('/',                      [RiskController::class, 'store'])->name('store');
        Route::get('/{accountId}/status',     [RiskController::class, 'status'])->name('status')
             ->where('accountId', '[0-9]+');
        Route::post('/{accountId}/reset',     [RiskController::class, 'reset'])->name('reset')
             ->where('accountId', '[0-9]+');
    });
});

// ==========================================
// PHASE 13 — COMMAND CENTER
// ==========================================
Route::middleware(['auth'])->group(function () {
    Route::get('/command-center', [\App\Http\Controllers\CommandCenterController::class, 'index'])->name('command-center');
    Route::get('/command-center/poll', [\App\Http\Controllers\CommandCenterController::class, 'poll'])->name('command-center.poll');
    Route::post('/command-center/command', [\App\Http\Controllers\CommandCenterController::class, 'sendCommand'])->name('command-center.command');
});

use App\Http\Controllers\AnalyticsController;

Route::middleware(['auth'])->group(function () {
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
});

use App\Http\Controllers\ReplayController;

Route::middleware(['auth'])->group(function () {

    Route::prefix('replay')->name('replay.')->group(function () {
        Route::get('/',        [ReplayController::class, 'index'])->name('index');
        Route::post('/',       [ReplayController::class, 'store'])->name('store');
        Route::get('/{id}',    [ReplayController::class, 'show'])->name('show')
             ->where('id', '[0-9]+');
    });

});


use App\Http\Controllers\DashboardController;

Route::middleware(['auth'])->group(function () {

    // Main dashboard — authenticated users land here after login
    Route::get('/dashboard', [DashboardController::class, 'index'])
         ->name('dashboard.index');

});

use App\Http\Controllers\ReportController;

Route::middleware(['auth'])->group(function () {

    Route::prefix('reports')->name('reports.')->group(function () {
        // Form — date range selector
        Route::get('/',        [ReportController::class, 'index'])
             ->name('index');

        // HTML preview (POST to avoid dates in URL on first load)
        Route::get('/generate', [ReportController::class, 'generate'])
             ->name('generate');

        // CSV download (GET — dates passed as query string)
        Route::get('/csv',     [ReportController::class, 'exportCsv'])
             ->name('csv');

        // Print / PDF (GET — standalone view, no layout)
        Route::get('/print',   [ReportController::class, 'printPdf'])
             ->name('print');
    });

});


use App\Http\Controllers\IsreController;

Route::middleware(['auth'])->group(function () {

    Route::prefix('isre')->name('isre.')->group(function () {
        // Main ISRE dashboard
        Route::get('/', [IsreController::class, 'index'])
             ->name('index');

        // Create / replace financial goal
        Route::post('/goal', [IsreController::class, 'storeGoal'])
             ->name('goal.store');

        // Accept a specific AI stake recommendation
        Route::post('/recommendation/{id}/accept', [IsreController::class, 'acceptRecommendation'])
             ->name('recommendation.accept')
             ->where('id', '[0-9]+');
    });

});


use App\Http\Controllers\NotificationController;

Route::middleware(['auth'])->group(function () {

    Route::prefix('notifications')->name('notifications.')->group(function () {
        // Inbox + Preferences (tabbed)
        Route::get('/', [NotificationController::class, 'index'])
             ->name('index');

        // Mark single notification read
        Route::post('/{id}/read', [NotificationController::class, 'markAsRead'])
             ->name('markAsRead');

        // Mark all read
        Route::post('/mark-all-read', [NotificationController::class, 'markAllAsRead'])
             ->name('markAllAsRead');

        // Save preferences
        Route::post('/settings', [NotificationController::class, 'updateSettings'])
             ->name('settings.update');
    });

});


use App\Http\Controllers\AuditLogController;

// ── Audit Logs ─────────────────────────────────────────────────────────────
Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('/audit-logs', [AuditLogController::class, 'index'])
         ->name('audit-logs.index');

});


// ── Strategy CRUD (add these alongside existing GET routes) ──────────────────
Route::middleware(['auth', 'verified'])->group(function () {

    Route::get   ('strategies/create',        [StrategyController::class, 'create'])->name('strategies.create');
    Route::post  ('strategies',               [StrategyController::class, 'store'])->name('strategies.store');
    Route::get   ('strategies/{id}/edit',     [StrategyController::class, 'edit'])->name('strategies.edit');
    Route::put   ('strategies/{id}',          [StrategyController::class, 'update'])->name('strategies.update');
    Route::delete('strategies/{id}',          [StrategyController::class, 'destroy'])->name('strategies.destroy');
    Route::post  ('strategies/{id}/toggle',   [StrategyController::class, 'toggleActive'])->name('strategies.toggle');

});

Route::post('/trading-accounts/{id}/sync', [App\Http\Controllers\TradingAccountController::class, 'sync'])
    ->name('trading-accounts.sync');


Route::resource('telegram-channels', App\Http\Controllers\TelegramChannelController::class)->except(['show']);
Route::post('telegram-channels/{id}/toggle', [App\Http\Controllers\TelegramChannelController::class, 'toggleActive'])->name('telegram-channels.toggle');


Route::post('/strategies/{identifier}/configure', [App\Http\Controllers\StrategyController::class, 'saveConfiguration'])
    ->name('strategies.configure');


// ── Phase D: Intelligent Stake Advisor ──
Route::prefix('advisor')->name('advisor.')->group(function (): void {
    Route::get('/', [\App\Http\Controllers\AdvisorController::class, 'index'])->name('index');
    Route::post('/{id}/accept', [\App\Http\Controllers\AdvisorController::class, 'accept'])->name('accept');
    Route::post('/{id}/reject', [\App\Http\Controllers\AdvisorController::class, 'reject'])->name('reject');
});

Route::get('/trading-accounts/live-status', [\App\Http\Controllers\TradingAccountController::class, 'liveStatus'])
    ->name('trading-accounts.status')
    ->middleware('auth');


Route::post('/trading-accounts/{id}/sync', [TradingAccountController::class, 'sync'])->name('trading-accounts.sync');
Route::post('/trading-accounts/{id}/verify', [TradingAccountController::class, 'verify'])->name('trading-accounts.verify'); // <-- ADD THIS




// Welcome / Landing Page
Route::get('/welcome', function () {
    return view('welcome');
})->name('welcome');

// OR if you want it as your homepage too:
Route::get('/', function () {
    return view('welcome');
})->name('home');
