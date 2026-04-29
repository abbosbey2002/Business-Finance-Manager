<?php

declare(strict_types=1);

namespace Modules\Bot\Services\Contracts;

interface TelegramClient
{
    /**
     * Send a text message. `replyMarkup` accepts the same Telegram structure
     * (reply_keyboard, inline_keyboard, remove_keyboard) — pass `null` to
     * leave the user's current keyboard untouched.
     *
     * @param  array<string, mixed>|null  $replyMarkup
     */
    public function sendMessage(int $chatId, string $text, ?array $replyMarkup = null, ?string $parseMode = null): void;

    /**
     * Edit the text of an existing message. Useful when the user pressed a
     * button on an inline keyboard and we want to replace the prompt with the
     * outcome ("✅ Saqlandi") rather than spamming a new message.
     */
    public function editMessageText(int $chatId, int $messageId, string $text, ?string $parseMode = null): void;

    /**
     * Acknowledge a callback-query so Telegram clears the loading spinner on
     * the user's side.
     */
    public function answerCallbackQuery(string $callbackQueryId, ?string $text = null): void;

    /**
     * Download a file by its Telegram file_id. Returns the absolute path on
     * the local disk where the file was saved. Caller is responsible for
     * cleanup once it has consumed the file.
     */
    public function downloadFile(string $fileId): string;
}
