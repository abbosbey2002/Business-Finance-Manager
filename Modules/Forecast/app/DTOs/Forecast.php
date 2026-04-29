<?php

declare(strict_types=1);

namespace Modules\Forecast\DTOs;

use Carbon\CarbonImmutable;

/**
 * Final result the projection job emits.
 *
 *  - `points` is one row per day across the horizon, including day-zero.
 *  - `breach` (if non-null) is the FIRST day on which the expected balance
 *    drops below the company threshold. Exposing it pre-computed keeps the
 *    daily job and the bot summary out of the day-loop.
 *  - `recurrences` is included so the dashboard can render an explainer
 *    ("rent £400 every ~30d", "supplier payment £150 every ~14d").
 */
final readonly class Forecast
{
    /**
     * @param  list<ProjectionPoint>  $points
     * @param  list<Recurrence>  $recurrences
     */
    public function __construct(
        public CarbonImmutable $generatedAt,
        public int $horizonDays,
        public int $startingBalanceMinor,
        public string $currency,
        public array $points,
        public array $recurrences,
        public ?ProjectionPoint $breach = null,
    ) {}
}
