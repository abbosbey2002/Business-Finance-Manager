<?php

declare(strict_types=1);

namespace App\Support\Data;

use App\Support\Money;
use Carbon\CarbonImmutable;

/**
 * DTO for creating a Transaction. Validation belongs in Form Requests; this DTO
 * is the typed payload that crosses the Service boundary.
 */
final readonly class CreateTransactionData
{
    /**
     * @param  array<string, mixed>|null  $sourceMeta
     */
    public function __construct(
        public string $type,
        public int $categoryId,
        public Money $amount,
        public CarbonImmutable $occurredOn,
        public ?string $note = null,
        public string $source = 'dashboard',
        public ?array $sourceMeta = null,
        public ?Money $original = null,
        public ?float $fxRate = null,
    ) {}
}
