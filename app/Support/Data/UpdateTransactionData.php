<?php

declare(strict_types=1);

namespace App\Support\Data;

use App\Support\Money;
use Carbon\CarbonImmutable;

/**
 * DTO for updating a Transaction. All fields optional — only non-null ones
 * participate in the update.
 */
final readonly class UpdateTransactionData
{
    public function __construct(
        public ?string $type = null,
        public ?int $categoryId = null,
        public ?Money $amount = null,
        public ?CarbonImmutable $occurredOn = null,
        public ?string $note = null,
        public ?string $reason = null,
        public ?Money $original = null,
        public ?float $fxRate = null,
    ) {}

    /**
     * Build a key/value array of only the fields the caller actually wants to change.
     *
     * @return array<string, mixed>
     */
    public function changes(): array
    {
        $changes = [];

        if ($this->type !== null) {
            $changes['type'] = $this->type;
        }

        if ($this->categoryId !== null) {
            $changes['category_id'] = $this->categoryId;
        }

        if ($this->amount !== null) {
            $changes['amount_minor'] = $this->amount->minor;
            $changes['currency'] = $this->amount->currency;
        }

        if ($this->occurredOn !== null) {
            $changes['occurred_on'] = $this->occurredOn->toDateString();
        }

        if ($this->note !== null) {
            $changes['note'] = $this->note;
        }

        if ($this->original !== null) {
            $changes['original_amount_minor'] = $this->original->minor;
            $changes['original_currency'] = $this->original->currency;
        }

        if ($this->fxRate !== null) {
            $changes['fx_rate'] = $this->fxRate;
        }

        return $changes;
    }
}
