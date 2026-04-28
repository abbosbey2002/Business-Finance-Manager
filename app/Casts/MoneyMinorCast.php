<?php

declare(strict_types=1);

namespace App\Casts;

use App\Support\Money;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Casts an `amount_minor` column + sibling `currency` column to a Money value object.
 *
 * Usage:
 *   protected $casts = [
 *       'amount' => MoneyMinorCast::class . ':amount_minor,currency',
 *   ];
 *
 * The cast reads from / writes to two underlying columns. The "virtual" attribute
 * (here `amount`) is what the application accesses; the database has `amount_minor`
 * + `currency`.
 *
 * @implements CastsAttributes<Money, Money|int|null>
 */
final class MoneyMinorCast implements CastsAttributes
{
    public function __construct(
        private readonly string $minorColumn = 'amount_minor',
        private readonly string $currencyColumn = 'currency',
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Money
    {
        $minor = $attributes[$this->minorColumn] ?? null;
        if ($minor === null) {
            return null;
        }

        /** @var string $currency */
        $currency = $attributes[$this->currencyColumn] ?? 'UZS';

        return new Money((int) $minor, $currency);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        if ($value === null) {
            return [
                $this->minorColumn => null,
            ];
        }

        if ($value instanceof Money) {
            return [
                $this->minorColumn => $value->minor,
                $this->currencyColumn => $value->currency,
            ];
        }

        if (is_int($value)) {
            return [$this->minorColumn => $value];
        }

        throw new InvalidArgumentException(
            'MoneyMinorCast can only set Money|int|null, got '.get_debug_type($value).'.'
        );
    }
}
