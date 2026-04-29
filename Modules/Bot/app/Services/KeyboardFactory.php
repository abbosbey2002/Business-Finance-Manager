<?php

declare(strict_types=1);

namespace Modules\Bot\Services;

/**
 * Telegram keyboard payloads used by the bot.
 *
 * Reply keyboards (the ones that look like a phone keypad) live here as raw
 * arrays — they are never persisted, just shipped to the Telegram API and the
 * client renders them. Inline keyboards (✅/🗑 etc.) are also here so the
 * `callback_data` strings stay in one file.
 *
 * IMPORTANT: the labels of the persistent reply keyboard double as routing
 * keys. {@see Modules\Bot\Services\Routing} matches incoming text messages
 * against these strings, so changing a label without updating the matcher
 * will silently break the menu shortcut.
 */
final class KeyboardFactory
{
    public const LABEL_ADD_EXPENSE = '➕ Harajat';

    public const LABEL_ADD_INCOME = '💰 Daromad';

    public const LABEL_THIS_MONTH = '📊 Bu oy';

    public const LABEL_REPORT = '📈 Hisobot';

    public const LABEL_SETTINGS = '⚙️ Sozlama';

    public const CALLBACK_CONFIRM = 'tx:confirm';

    public const CALLBACK_CANCEL = 'tx:cancel';

    /**
     * Persistent main menu shown at the bottom of the chat. Pinned by Telegram
     * via `is_persistent` so it survives keyboard hides.
     *
     * @return array<string, mixed>
     */
    public function mainMenu(): array
    {
        return [
            'keyboard' => [
                [['text' => self::LABEL_ADD_EXPENSE], ['text' => self::LABEL_ADD_INCOME]],
                [['text' => self::LABEL_THIS_MONTH], ['text' => self::LABEL_REPORT]],
                [['text' => self::LABEL_SETTINGS]],
            ],
            'resize_keyboard' => true,
            'is_persistent' => true,
        ];
    }

    /**
     * One-button keyboard prompting the user to share their phone contact.
     *
     * @return array<string, mixed>
     */
    public function requestContact(string $buttonLabel): array
    {
        return [
            'keyboard' => [
                [['text' => $buttonLabel, 'request_contact' => true]],
            ],
            'resize_keyboard' => true,
            'one_time_keyboard' => true,
        ];
    }

    /**
     * Inline confirm/cancel under a pending-transaction prompt.
     *
     * @return array<string, mixed>
     */
    public function confirmTransaction(string $confirmLabel, string $cancelLabel): array
    {
        return [
            'inline_keyboard' => [
                [
                    ['text' => $confirmLabel, 'callback_data' => self::CALLBACK_CONFIRM],
                    ['text' => $cancelLabel, 'callback_data' => self::CALLBACK_CANCEL],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function removeKeyboard(): array
    {
        return ['remove_keyboard' => true];
    }

    /**
     * @return list<string>
     */
    public static function menuLabels(): array
    {
        return [
            self::LABEL_ADD_EXPENSE,
            self::LABEL_ADD_INCOME,
            self::LABEL_THIS_MONTH,
            self::LABEL_REPORT,
            self::LABEL_SETTINGS,
        ];
    }
}
