<?php

declare(strict_types=1);

namespace Modules\Bot\Services\TelegramClient;

use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use JsonException;
use Modules\Bot\Exceptions\TelegramApiFailed;
use Modules\Bot\Services\Contracts\TelegramClient;
use Telegram\Bot\Api;
use Throwable;

/**
 * Adapter on top of `irazasyed/telegram-bot-sdk`.
 *
 * Why a wrapper instead of using the Api directly:
 *   - `sendMessage`/`answerCallbackQuery` callers don't need to know the SDK's
 *     `array $params` convention; they pass typed args.
 *   - File downloads have to round-trip through the file API; we hide that.
 *   - Tests mock the contract — they never touch Guzzle or HTTP.
 */
final class SdkTelegramClient implements TelegramClient
{
    public function __construct(
        private readonly Api $api,
        private readonly FilesystemManager $filesystem,
        private readonly string $botToken,
        private readonly string $mediaDisk,
        private readonly string $mediaDir,
    ) {}

    public function sendMessage(int $chatId, string $text, ?array $replyMarkup = null, ?string $parseMode = null): void
    {
        $params = [
            'chat_id' => $chatId,
            'text' => $text,
        ];

        if ($parseMode !== null) {
            $params['parse_mode'] = $parseMode;
        }

        if ($replyMarkup !== null) {
            try {
                $params['reply_markup'] = json_encode($replyMarkup, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            } catch (JsonException $e) {
                throw TelegramApiFailed::from('reply_markup encode: '.$e->getMessage(), $e);
            }
        }

        try {
            $this->api->sendMessage($params);
        } catch (Throwable $e) {
            throw TelegramApiFailed::from('sendMessage: '.$e->getMessage(), $e);
        }
    }

    public function editMessageText(int $chatId, int $messageId, string $text, ?string $parseMode = null): void
    {
        $params = [
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'text' => $text,
        ];

        if ($parseMode !== null) {
            $params['parse_mode'] = $parseMode;
        }

        try {
            $this->api->editMessageText($params);
        } catch (Throwable $e) {
            throw TelegramApiFailed::from('editMessageText: '.$e->getMessage(), $e);
        }
    }

    public function answerCallbackQuery(string $callbackQueryId, ?string $text = null): void
    {
        $params = ['callback_query_id' => $callbackQueryId];

        if ($text !== null) {
            $params['text'] = $text;
        }

        try {
            $this->api->answerCallbackQuery($params);
        } catch (Throwable $e) {
            throw TelegramApiFailed::from('answerCallbackQuery: '.$e->getMessage(), $e);
        }
    }

    public function downloadFile(string $fileId): string
    {
        try {
            $file = $this->api->getFile(['file_id' => $fileId]);
        } catch (Throwable $e) {
            throw TelegramApiFailed::from('getFile: '.$e->getMessage(), $e);
        }

        $filePath = (string) $file->get('file_path', '');
        if ($filePath === '') {
            throw TelegramApiFailed::from("getFile returned empty file_path for {$fileId}");
        }

        $url = "https://api.telegram.org/file/bot{$this->botToken}/{$filePath}";

        $response = Http::timeout(30)->get($url);

        if (! $response->successful()) {
            throw TelegramApiFailed::from("file download failed: HTTP {$response->status()} for {$fileId}");
        }

        $disk = $this->filesystem->disk($this->mediaDisk);
        $relative = $this->mediaDir.'/'.Str::random(40).'-'.basename($filePath);
        $disk->put($relative, $response->body());

        $absolute = $disk->path($relative);

        if (! is_file($absolute)) {
            throw TelegramApiFailed::from("could not resolve absolute path for {$relative}");
        }

        return $absolute;
    }
}
