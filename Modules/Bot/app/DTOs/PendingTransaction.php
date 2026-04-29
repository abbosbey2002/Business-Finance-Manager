<?php

declare(strict_types=1);

namespace Modules\Bot\DTOs;

use Modules\Bot\Services\ConversationStore\RedisConversationStore;

/**
 * A transaction the user has described but not yet confirmed.
 *
 * Held in conversation state between "user said it" and "user pressed ✅".
 * Pure data — see {@see RedisConversationStore}
 * for persistence.
 */
final readonly class PendingTransaction
{
    public function __construct(
        public string $type,                 // 'income' | 'expense'
        public int $amountMinor,
        public string $currency,
        public ?string $categoryHint,
        public ?string $note,
        public ?string $occurredOn,          // 'YYYY-MM-DD' or null = today
        public string $source,               // 'text' | 'voice' | 'photo'
        public ?string $sourceText = null,   // original message / transcript
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'amount_minor' => $this->amountMinor,
            'currency' => $this->currency,
            'category_hint' => $this->categoryHint,
            'note' => $this->note,
            'occurred_on' => $this->occurredOn,
            'source' => $this->source,
            'source_text' => $this->sourceText,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            type: (string) ($data['type'] ?? 'expense'),
            amountMinor: (int) ($data['amount_minor'] ?? 0),
            currency: (string) ($data['currency'] ?? 'UZS'),
            categoryHint: isset($data['category_hint']) ? (string) $data['category_hint'] : null,
            note: isset($data['note']) ? (string) $data['note'] : null,
            occurredOn: isset($data['occurred_on']) ? (string) $data['occurred_on'] : null,
            source: (string) ($data['source'] ?? 'text'),
            sourceText: isset($data['source_text']) ? (string) $data['source_text'] : null,
        );
    }
}
