<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Bot\Http\Controllers\TelegramWebhookController;

Route::post('/telegram/webhook/{secret}', TelegramWebhookController::class)
    ->name('bot.telegram.webhook')
    ->where('secret', '[A-Za-z0-9_\-]+');
