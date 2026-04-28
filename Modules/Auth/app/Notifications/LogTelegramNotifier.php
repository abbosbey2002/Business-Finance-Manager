<?php

declare(strict_types=1);

namespace Modules\Auth\Notifications;

use Illuminate\Support\Facades\Log;

/**
 * Default {@see TelegramNotifier} until Phase 5 wires the real bot.
 *
 * Writes the would-be message to the application log under the `telegram`
 * channel. In dev you can `make logs-app` and watch it; in tests, fakes pick
 * it up via the global Log facade.
 */
final class LogTelegramNotifier implements TelegramNotifier
{
    public function send(string $telegramId, string $message): bool
    {
        Log::channel(config('logging.default'))->info('[telegram-stub] message would be sent', [
            'telegram_id' => $telegramId,
            'message' => $message,
        ]);

        return true;
    }
}
