<?php

declare(strict_types=1);

namespace Modules\Bot\Support;

use Modules\Ai\DTOs\Intent;
use Modules\Bot\DTOs\PendingTransaction;

/**
 * Convert an Ai-module {@see Intent} into the bot-module {@see PendingTransaction}.
 *
 * Stays inside the Bot module so the Ai module never has to know about the
 * bot's pending-confirm flow. Intent values are already validated by the
 * classifier — this is a pure mapping with one defaulting rule:
 * `occurred_on` is rendered as a date string for the user-facing prompt.
 */
final class IntentToPending
{
    public static function from(Intent $intent, string $source): ?PendingTransaction
    {
        if ($intent->type === null || $intent->amountMinor === null || $intent->amountMinor <= 0 || $intent->currency === null) {
            return null;
        }

        return new PendingTransaction(
            type: $intent->type,
            amountMinor: $intent->amountMinor,
            currency: $intent->currency,
            categoryHint: $intent->categoryHint,
            note: $intent->note,
            occurredOn: $intent->occurredOn?->toDateString(),
            source: $source,
            sourceText: $intent->text !== '' ? $intent->text : null,
        );
    }
}
