<?php

declare(strict_types=1);

namespace Modules\Forecast\Services\Contracts;

use Modules\Company\Models\Company;
use Modules\Forecast\DTOs\Forecast;
use Modules\Forecast\DTOs\ProjectionPoint;

interface ForecastService
{
    /**
     * Compute the cash-flow projection for a company.
     *
     * Implementations must:
     *  - sum *all* transactions to date for the starting balance (not just
     *    the lookback window — historical balance carries forward),
     *  - re-use {@see RecurringDetector} for the cadence side,
     *  - emit one {@see ProjectionPoint} per day
     *    across the requested horizon, inclusive of day 0,
     *  - populate `breach` with the first day below threshold, or null.
     */
    public function project(Company $company, int $horizonDays, int $minBalanceMinor): Forecast;
}
