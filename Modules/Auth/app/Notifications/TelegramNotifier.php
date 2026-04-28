<?php

declare(strict_types=1);

namespace Modules\Auth\Notifications;

/**
 * Abstraction over the Telegram Bot API.
 *
 * Phase 5 (the Bot module) ships the real implementation that calls
 * `Telegram\Bot\Api::sendMessage()` from inside a queued job. Until then,
 * {@see LogTelegramNotifier} fulfils the contract by writing to the laravel
 * log so flows that need a Telegram message (magic-link delivery, 2FA codes)
 * are wired end-to-end and only need a binding swap to go live.
 */
interface TelegramNotifier
{
    /**
     * Send a plain-text message to a Telegram chat. Returns true if the call
     * succeeded (or was queued for delivery), false on hard failure.
     */
    public function send(string $telegramId, string $message): bool;
}
