<?php

declare(strict_types=1);

namespace Modules\Forecast\DTOs;

use Carbon\CarbonImmutable;

/**
 * One day on the projected balance curve.
 *
 * `expectedMinor` is the deterministic outcome assuming each detected
 * recurrence fires exactly on its `nextDueOn`. The `low`/`high` bands widen
 * over time because the further out we go, the more cumulative recurring
 * deltas pile up — so the per-day uncertainty grows monotonically.
 */
final readonly class ProjectionPoint
{
    public function __construct(
        public CarbonImmutable $date,
        public int $expectedMinor,
        public int $lowMinor,
        public int $highMinor,
        public string $currency,
    ) {}
}
