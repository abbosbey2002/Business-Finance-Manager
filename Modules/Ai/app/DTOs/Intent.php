<?php

declare(strict_types=1);

namespace Modules\Ai\DTOs;

use Carbon\CarbonImmutable;

/**
 * Structured output of the intent classifier.
 *
 * The classifier maps free-form user text to one of three top-level intents:
 *  - transaction_create — user is reporting an income or expense
 *  - query              — user is asking a question about company finances
 *  - unknown            — model could not classify with sufficient confidence
 *
 * For `transaction_create`, transaction fields are populated. For `query`, only
 * `text` (the original question) and `confidence` are meaningful. When the model
 * is unsure but a clarifying question would help, `clarification` is set and the
 * caller is expected to ask the user before saving anything (ADR-0008).
 */
final readonly class Intent
{
    public const KIND_TRANSACTION_CREATE = 'transaction_create';

    public const KIND_QUERY = 'query';

    public const KIND_UNKNOWN = 'unknown';

    public const TYPE_INCOME = 'income';

    public const TYPE_EXPENSE = 'expense';

    public function __construct(
        public string $kind,
        public float $confidence,
        public string $text,
        public ?string $type = null,
        public ?int $amountMinor = null,
        public ?string $currency = null,
        public ?string $categoryHint = null,
        public ?string $note = null,
        public ?CarbonImmutable $occurredOn = null,
        public ?string $clarification = null,
    ) {}

    public function isTransactionCreate(): bool
    {
        return $this->kind === self::KIND_TRANSACTION_CREATE;
    }

    public function isQuery(): bool
    {
        return $this->kind === self::KIND_QUERY;
    }

    public function needsClarification(): bool
    {
        return $this->clarification !== null && $this->clarification !== '';
    }
}
