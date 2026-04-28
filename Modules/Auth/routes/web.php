<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Auth\Http\Controllers\DevicesController;
use Modules\Auth\Http\Controllers\MagicLinkController;
use Modules\Auth\Http\Controllers\RegisterController;
use Modules\Auth\Http\Controllers\SessionController;
use Modules\Auth\Http\Controllers\TelegramBindingController;
use Modules\Auth\Http\Controllers\TwoFactorController;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [SessionController::class, 'showLogin'])->name('auth.login');
    Route::post('/login', [SessionController::class, 'login']);

    Route::get('/register', [RegisterController::class, 'show'])->name('auth.register');
    Route::post('/register', [RegisterController::class, 'register']);

    // Magic link (passwordless) sign-in.
    Route::get('/magic-link', [MagicLinkController::class, 'show'])->name('auth.magic-link.show');
    Route::post('/magic-link', [MagicLinkController::class, 'request'])->name('auth.magic-link.request');
    Route::get('/magic-link/{token}', [MagicLinkController::class, 'consume'])->name('auth.magic-link.consume');

    // Two-factor challenge — guarded by a session flag set during login.
    Route::get('/two-factor', [TwoFactorController::class, 'show'])->name('auth.two-factor.show');
    Route::post('/two-factor', [TwoFactorController::class, 'verify'])->name('auth.two-factor.verify');
    Route::post('/two-factor/resend', [TwoFactorController::class, 'resend'])->name('auth.two-factor.resend');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [SessionController::class, 'logout'])->name('auth.logout');

    // Telegram binding management.
    Route::post('/settings/telegram/refresh', [TelegramBindingController::class, 'refresh'])
        ->name('auth.telegram.refresh');
    Route::delete('/settings/telegram', [TelegramBindingController::class, 'destroy'])
        ->name('auth.telegram.destroy');
    Route::post('/settings/telegram/2fa', [TelegramBindingController::class, 'toggleTwoFactor'])
        ->name('auth.telegram.2fa.toggle');

    // Active devices / sessions.
    Route::delete('/settings/devices/others', [DevicesController::class, 'destroyOthers'])
        ->name('auth.devices.destroy-others');
    Route::delete('/settings/devices/{sessionId}', [DevicesController::class, 'destroy'])
        ->name('auth.devices.destroy');
});
