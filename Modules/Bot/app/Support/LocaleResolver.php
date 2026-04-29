<?php

declare(strict_types=1);

namespace Modules\Bot\Support;

use App\Models\User;
use Modules\Bot\DTOs\Update;

/**
 * Picks the locale to reply in.
 *
 * Order of precedence:
 *   1. The user's stored `language` column once they are linked (their explicit
 *      choice on the dashboard).
 *   2. The Telegram client `language_code` from the incoming update — narrowed
 *      to the three locales the bot supports.
 *   3. Default `uz`.
 */
final class LocaleResolver
{
    public const SUPPORTED = ['uz', 'ru', 'en'];

    public static function resolve(?User $user, Update $update): string
    {
        if ($user !== null && in_array($user->language, self::SUPPORTED, true)) {
            return $user->language;
        }

        $code = strtolower(substr($update->languageCode, 0, 2));

        return in_array($code, self::SUPPORTED, true) ? $code : 'uz';
    }
}
