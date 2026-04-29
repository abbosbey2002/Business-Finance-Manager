<?php

declare(strict_types=1);

namespace Modules\Bot\Support;

/**
 * Normalises a phone number to E.164-ish form used in `users.phone`.
 *
 * Strips spaces, hyphens, parentheses, and (importantly) the `00` IDD prefix
 * that some Uzbek users type instead of `+`. Telegram's contact-share payload
 * sometimes drops the leading `+`, so we restore it for any all-digit input.
 *
 * Not a full libphonenumber replacement — we accept any 9–15 digit number and
 * trust the database UNIQUE index to prevent collisions.
 */
final class PhoneNormalizer
{
    public static function normalize(string $value): ?string
    {
        $clean = (string) preg_replace('/[\s\-()\.]/', '', trim($value));

        if ($clean === '') {
            return null;
        }

        if (str_starts_with($clean, '00')) {
            $clean = '+'.substr($clean, 2);
        }

        if (! str_starts_with($clean, '+') && preg_match('/^\d+$/', $clean) === 1) {
            $clean = '+'.$clean;
        }

        if (preg_match('/^\+\d{9,15}$/', $clean) !== 1) {
            return null;
        }

        return $clean;
    }
}
