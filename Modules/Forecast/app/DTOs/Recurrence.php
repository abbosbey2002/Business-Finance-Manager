<?php

declare(strict_types=1);

namespace Modules\Forecast\DTOs;

use Carbon\CarbonImmutable;

/**
 * A detected recurring transaction stream.
 *
 * "Recurring" here means the company has, in the lookback window, paid or
 * received roughly-the-same amount in the same category at roughly-the-same
 * cadence. The fields are derived statistics:
 *
 *  - `periodDays` is the *snapped* gap (7/14/30/90), not the raw median.
 *  - `amountMinor` is the median of the observed amounts (resists outliers).
 *  - `confidence` ∈ [0,1] reflects how stable the cadence is — high when the
 *    gaps cluster tightly around the median, low when they vary widely.
 *  - `nextDueOn` is `lastSeenOn + periodDays`, used by the projector to
 *    decide when to apply this stream in the future.
 */
final readonly class Recurrence
{
    public const TYPE_INCOME = 'income';

    public const TYPE_EXPENSE = 'expense';

    public function __construct(
        public int $categoryId,
        public string $categoryName,
        public string $type,
        public int $amountMinor,
        public string $currency,
        public int $periodDays,
        public float $confidence,
        public CarbonImmutable $lastSeenOn,
        public CarbonImmutable $nextDueOn,
        public int $observations,
    ) {}
}
