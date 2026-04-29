<?php

declare(strict_types=1);

namespace Modules\Forecast\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Modules\Company\Models\Company;
use Modules\Forecast\DTOs\Forecast;
use Modules\Forecast\DTOs\ProjectionPoint;
use Modules\Forecast\DTOs\Recurrence;
use Modules\Forecast\Services\Contracts\ForecastService;
use Modules\Forecast\Services\Contracts\RecurringDetector;

/**
 * Cash-flow projection.
 *
 * Two inputs:
 *   1. Starting balance — sum of *all-time* income minus expense for the
 *      company. We deliberately ignore the lookback window for this number;
 *      the historical run-up matters.
 *   2. Detected recurrences — the cadence side, computed by
 *      {@see RecurringDetector} over the lookback window.
 *
 * Day-by-day:
 *   - For each recurrence, while next_due ≤ current_day, apply its delta
 *     and advance next_due by period_days.
 *   - Emit a ProjectionPoint with the running balance.
 *
 * Confidence band:
 *   - We accumulate the absolute total of recurring deltas applied since
 *     day 0 — that's the "uncertainty stock". The half-width of the band is
 *     `confidence_band` × accumulated_abs_delta. Day 0 has zero uncertainty;
 *     day 30 has the most.
 *
 * `breach` short-circuits to the first day below threshold — if the
 * starting balance is *already* below threshold, day 0 wins.
 */
final class ForecastServiceImpl implements ForecastService
{
    public function __construct(
        private readonly RecurringDetector $detector,
    ) {}

    public function project(Company $company, int $horizonDays, int $minBalanceMinor): Forecast
    {
        $now = CarbonImmutable::now($company->timezone ?: 'UTC')->startOfDay();
        $lookback = (int) config('forecast.lookback_days', 90);
        $bandFactor = (float) config('forecast.confidence_band', 0.20);

        $startingBalance = $this->currentBalanceMinor($company);
        $recurrences = $this->detector->detect($company, $lookback);
        $currency = $company->default_currency;

        // Working copies — we mutate next_due as we walk forward.
        $cursors = array_map(
            static fn (Recurrence $r): array => ['nextDue' => $r->nextDueOn, 'rec' => $r],
            $recurrences,
        );

        $balance = $startingBalance;
        /** @var list<ProjectionPoint> $points */
        $points = [];
        $cumulativeAbsDelta = 0;
        $breach = null;

        for ($day = 0; $day <= $horizonDays; $day++) {
            $date = $now->addDays($day);

            // Apply every recurrence whose next_due ≤ today. The while loop
            // covers the case where a fast-cadence recurrence fires multiple
            // times in one step (e.g. weekly on the boundary of horizonDays
            // when day == 0 already hits — rare but defensible).
            foreach ($cursors as $i => $cursor) {
                while ($cursor['nextDue']->lessThanOrEqualTo($date)) {
                    $delta = $cursor['rec']->type === Recurrence::TYPE_INCOME
                        ? $cursor['rec']->amountMinor
                        : -$cursor['rec']->amountMinor;

                    $balance += $delta;
                    $cumulativeAbsDelta += abs($delta);

                    $cursor['nextDue'] = $cursor['nextDue']->addDays($cursor['rec']->periodDays);
                }
                $cursors[$i] = $cursor;
            }

            $bandHalf = (int) round($cumulativeAbsDelta * $bandFactor);

            $point = new ProjectionPoint(
                date: $date,
                expectedMinor: $balance,
                lowMinor: $balance - $bandHalf,
                highMinor: $balance + $bandHalf,
                currency: $currency,
            );

            $points[] = $point;

            if ($breach === null && $balance < $minBalanceMinor) {
                $breach = $point;
            }
        }

        return new Forecast(
            generatedAt: CarbonImmutable::now(),
            horizonDays: $horizonDays,
            startingBalanceMinor: $startingBalance,
            currency: $currency,
            points: $points,
            recurrences: $recurrences,
            breach: $breach,
        );
    }

    private function currentBalanceMinor(Company $company): int
    {
        /** @var array{income: int|null, expense: int|null} $sums */
        $sums = (array) DB::table('transactions')
            ->whereNull('deleted_at')
            ->where('company_id', $company->id)
            ->selectRaw("COALESCE(SUM(CASE WHEN type='income' THEN amount_minor END), 0) as income")
            ->selectRaw("COALESCE(SUM(CASE WHEN type='expense' THEN amount_minor END), 0) as expense")
            ->first();

        return (int) ($sums['income'] ?? 0) - (int) ($sums['expense'] ?? 0);
    }
}
