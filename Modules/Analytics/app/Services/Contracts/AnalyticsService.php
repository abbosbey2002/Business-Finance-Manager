<?php

declare(strict_types=1);

namespace Modules\Analytics\Services\Contracts;

use App\Support\Data\DatePeriod;
use App\Support\Money;
use Illuminate\Support\Collection;
use Modules\Company\Models\Company;

interface AnalyticsService
{
    /**
     * Sum of `amount_minor` for the given type ('income'|'expense') over the period.
     */
    public function totalsForPeriod(Company $company, string $type, DatePeriod $period): Money;

    /**
     * Per-category aggregates over the period.
     *
     * @return Collection<int, object{category_id: int, category_name: string, type: string, color: ?string, total_minor: int, transaction_count: int}>
     */
    public function breakdownByCategory(Company $company, DatePeriod $period, ?string $type = null): Collection;

    /**
     * Compare two periods. Returns:
     *   current        — Money sum for $current
     *   previous       — Money sum for $previous
     *   delta_minor    — current.minor - previous.minor
     *   delta_pct      — (delta_minor / previous.minor) * 100, or null when previous is zero
     *
     * @return array{current: Money, previous: Money, delta_minor: int, delta_pct: ?float}
     */
    public function comparePeriodOverPeriod(Company $company, string $type, DatePeriod $current, DatePeriod $previous): array;
}
