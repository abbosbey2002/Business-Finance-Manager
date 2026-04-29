<?php

declare(strict_types=1);

namespace Modules\Bot\DTOs;

/**
 * Parsed Telegram update.
 *
 * The raw payload Telegram sends has dozens of optional shapes; we narrow it
 * down to the fields our handlers actually use. Anything not represented here
 * (channel posts, edited messages, etc.) is treated as `KIND_UNHANDLED` and
 * silently acknowledged.
 *
 * @see https://core.telegram.org/bots/api#update
 */
final readonly class Update
{
    public const KIND_COMMAND = 'command';

    public const KIND_TEXT = 'text';

    public const KIND_VOICE = 'voice';

    public const KIND_PHOTO = 'photo';

    public const KIND_CONTACT = 'contact';

    public const KIND_CALLBACK = 'callback';

    public const KIND_UNHANDLED = 'unhandled';

    /**
     * @param  array<string, mixed>  $raw  full original payload, kept for logging / replay
     */
    public function __construct(
        public string $kind,
        public int $chatId,
        public int $userId,
        public ?int $messageId,
        public string $languageCode,
        public ?string $text = null,
        public ?string $command = null,
        /** Argument tail of a slash-command, e.g. /start abc123 → 'abc123'. */
        public ?string $commandArgs = null,
        public ?string $voiceFileId = null,
        public ?int $voiceDurationSeconds = null,
        public ?string $photoFileId = null,
        public ?string $photoCaption = null,
        public ?string $contactPhone = null,
        public ?int $contactSharedUserId = null,
        public ?string $callbackQueryId = null,
        public ?string $callbackData = null,
        public array $raw = [],
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromPayload(array $payload): self
    {
        $callback = is_array($payload['callback_query'] ?? null) ? $payload['callback_query'] : null;
        if ($callback !== null) {
            $message = is_array($callback['message'] ?? null) ? $callback['message'] : [];
            $chat = is_array($message['chat'] ?? null) ? $message['chat'] : [];
            $from = is_array($callback['from'] ?? null) ? $callback['from'] : [];

            return new self(
                kind: self::KIND_CALLBACK,
                chatId: (int) ($chat['id'] ?? $from['id'] ?? 0),
                userId: (int) ($from['id'] ?? 0),
                messageId: isset($message['message_id']) ? (int) $message['message_id'] : null,
                languageCode: (string) ($from['language_code'] ?? 'uz'),
                callbackQueryId: isset($callback['id']) ? (string) $callback['id'] : null,
                callbackData: isset($callback['data']) ? (string) $callback['data'] : null,
                raw: $payload,
            );
        }

        $message = is_array($payload['message'] ?? null) ? $payload['message'] : null;
        if ($message === null) {
            return new self(
                kind: self::KIND_UNHANDLED,
                chatId: 0,
                userId: 0,
                messageId: null,
                languageCode: 'uz',
                raw: $payload,
            );
        }

        $chat = is_array($message['chat'] ?? null) ? $message['chat'] : [];
        $from = is_array($message['from'] ?? null) ? $message['from'] : [];
        $chatId = (int) ($chat['id'] ?? 0);
        $userId = (int) ($from['id'] ?? 0);
        $messageId = isset($message['message_id']) ? (int) $message['message_id'] : null;
        $lang = (string) ($from['language_code'] ?? 'uz');

        if (isset($message['voice']) && is_array($message['voice'])) {
            return new self(
                kind: self::KIND_VOICE,
                chatId: $chatId,
                userId: $userId,
                messageId: $messageId,
                languageCode: $lang,
                voiceFileId: isset($message['voice']['file_id']) ? (string) $message['voice']['file_id'] : null,
                voiceDurationSeconds: isset($message['voice']['duration']) ? (int) $message['voice']['duration'] : null,
                raw: $payload,
            );
        }

        if (isset($message['photo']) && is_array($message['photo']) && $message['photo'] !== []) {
            // Telegram returns a list of PhotoSize variants — pick the largest
            // (last). The list is documented to be sorted ascending by size.
            /** @var array{file_id?: mixed, file_size?: mixed} $largest */
            $largest = end($message['photo']) ?: [];

            return new self(
                kind: self::KIND_PHOTO,
                chatId: $chatId,
                userId: $userId,
                messageId: $messageId,
                languageCode: $lang,
                photoFileId: isset($largest['file_id']) ? (string) $largest['file_id'] : null,
                photoCaption: isset($message['caption']) ? (string) $message['caption'] : null,
                raw: $payload,
            );
        }

        if (isset($message['contact']) && is_array($message['contact'])) {
            return new self(
                kind: self::KIND_CONTACT,
                chatId: $chatId,
                userId: $userId,
                messageId: $messageId,
                languageCode: $lang,
                contactPhone: isset($message['contact']['phone_number']) ? (string) $message['contact']['phone_number'] : null,
                contactSharedUserId: isset($message['contact']['user_id']) ? (int) $message['contact']['user_id'] : null,
                raw: $payload,
            );
        }

        $text = isset($message['text']) ? (string) $message['text'] : null;

        if ($text !== null && str_starts_with($text, '/')) {
            $parts = explode(' ', $text, 2);
            $commandHead = ltrim($parts[0], '/');
            // Strip @BotName suffix: `/start@MyBot` → `start`.
            $commandHead = (string) preg_replace('/@.*$/', '', $commandHead);

            return new self(
                kind: self::KIND_COMMAND,
                chatId: $chatId,
                userId: $userId,
                messageId: $messageId,
                languageCode: $lang,
                text: $text,
                command: $commandHead,
                commandArgs: isset($parts[1]) && $parts[1] !== '' ? $parts[1] : null,
                raw: $payload,
            );
        }

        if ($text !== null && $text !== '') {
            return new self(
                kind: self::KIND_TEXT,
                chatId: $chatId,
                userId: $userId,
                messageId: $messageId,
                languageCode: $lang,
                text: $text,
                raw: $payload,
            );
        }

        return new self(
            kind: self::KIND_UNHANDLED,
            chatId: $chatId,
            userId: $userId,
            messageId: $messageId,
            languageCode: $lang,
            raw: $payload,
        );
    }
}
