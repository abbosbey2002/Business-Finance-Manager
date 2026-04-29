<?php

declare(strict_types=1);

namespace Modules\Bot\Tests;

use Modules\Bot\Services\Contracts\TelegramClient;

/**
 * Records every outbound API call so tests can assert against them.
 *
 * Two seams beyond the contract:
 *   - `$downloadPath` is the path returned by `downloadFile()` — set it in
 *     each test to the fixture you want consumed.
 *   - the recorded message log is publicly readable via `messages()` etc.
 */
final class FakeTelegramClient implements TelegramClient
{
    /** @var list<array{chat_id: int, text: string, reply_markup: array<string, mixed>|null, parse_mode: ?string}> */
    public array $sent = [];

    /** @var list<array{chat_id: int, message_id: int, text: string, parse_mode: ?string}> */
    public array $edited = [];

    /** @var list<array{callback_query_id: string, text: ?string}> */
    public array $callbacksAcked = [];

    /** @var list<string> */
    public array $downloadedFileIds = [];

    public string $downloadPath = '';

    public function sendMessage(int $chatId, string $text, ?array $replyMarkup = null, ?string $parseMode = null): void
    {
        $this->sent[] = [
            'chat_id' => $chatId,
            'text' => $text,
            'reply_markup' => $replyMarkup,
            'parse_mode' => $parseMode,
        ];
    }

    public function editMessageText(int $chatId, int $messageId, string $text, ?string $parseMode = null): void
    {
        $this->edited[] = [
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'text' => $text,
            'parse_mode' => $parseMode,
        ];
    }

    public function answerCallbackQuery(string $callbackQueryId, ?string $text = null): void
    {
        $this->callbacksAcked[] = ['callback_query_id' => $callbackQueryId, 'text' => $text];
    }

    public function downloadFile(string $fileId): string
    {
        $this->downloadedFileIds[] = $fileId;

        return $this->downloadPath;
    }

    /**
     * @return list<string>
     */
    public function texts(): array
    {
        return array_map(static fn (array $row): string => $row['text'], $this->sent);
    }

    public function lastSent(): ?array
    {
        return $this->sent === [] ? null : $this->sent[array_key_last($this->sent)];
    }
}
