<?php

declare(strict_types=1);

namespace Modules\Forecast\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Modules\Company\Models\Company;
use Modules\Forecast\DTOs\Recurrence;
use Modules\Forecast\Services\Contracts\RecurringDetector;

/**
 * Statistical detector for recurring income/expense streams.
 *
 * Algorithm (per (company, category, type)):
 *   1. Collect transactions in last N days, sorted ascending by `occurred_on`.
 *   2. Need ≥ 2 transactions = at least 1 inter-transaction gap. Single-shot
 *      transactions are NOT recurring — they fall through.
 *   3. Compute the gaps in days. Reject if median gap < 5 (sub-weekly noise)
 *      or > 95 (annual rent doesn't help a 30-day projection).
 *   4. Snap the median to a fixed bucket {7, 14, 30, 90}. This makes
 *      projections intelligible to the user — "every ~30 days" is more
 *      useful than "every 27.3 days".
 *   5. Stability score: 1 − (mean abs deviation from median) / median.
 *      Fall through if score < 0.5.
 *   6. Amount = median of observed amounts (robust to one big outlier).
 *
 * Why median over mean for the amount: rent is usually exactly the same
 * number every month, but a one-off late fee can spike the mean by 20%.
 */
final class RecurringDetectorImpl implements RecurringDetector
{
    private const PERIOD_BUCKETS = [7, 14, 30, 90];

    private const MIN_OBSERVATIONS = 2;

    private const MIN_GAP_DAYS = 5;

    private const MAX_GAP_DAYS = 95;

    private const MIN_STABILITY = 0.5;

    public function detect(Company $company, int $lookbackDays): array
    {
        $cutoff = CarbonImmutable::now()->subDays($lookbackDays)->toDateString();

        $rows = DB::table('transactions as t')
            ->join('categories as c', 'c.id', '=', 't.category_id')
            ->whereNull('t.deleted_at')
            ->where('t.company_id', $company->id)
            ->where('t.occurred_on', '>=', $cutoff)
            ->orderBy('t.occurred_on')
            ->select(['t.category_id', 't.type', 't.amount_minor', 't.occurred_on', 't.currency', 'c.name as category_name'])
            ->get();

        /** @var array<string, array{type: string, name: string, currency: string, category_id: int, rows: list<array{occurred_on: string, amount_minor: int}>}> $groups */
        $groups = [];

        foreach ($rows as $row) {
            $key = (string) $row->category_id.':'.(string) $row->type;
            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'type' => (string) $row->type,
                    'name' => (string) $row->category_name,
                    'currency' => (string) $row->currency,
                    'category_id' => (int) $row->category_id,
                    'rows' => [],
                ];
            }
            $groups[$key]['rows'][] = [
                'occurred_on' => (string) $row->occurred_on,
                'amount_minor' => (int) $row->amount_minor,
            ];
        }

        $recurrences = [];
        foreach ($groups as $group) {
            $rec = $this->classify($group);
            if ($rec !== null) {
                $recurrences[] = $rec;
            }
        }

        return $recurrences;
    }

    /**
     * @param  array{rows: list<array{occurred_on: string, amount_minor: int}>, type: string, name: string, currency: string, category_id: int}  $group
     */
    private function classify(array $group): ?Recurrence
    {
        $rows = $group['rows'];
        if (count($rows) < self::MIN_OBSERVATIONS) {
            return null;
        }

        $dates = array_map(static fn (array $r): CarbonImmutable => CarbonImmutable::parse($r['occurred_on']), $rows);
        $amounts = array_map(static fn (array $r): int => $r['amount_minor'], $rows);

        $gaps = [];
        for ($i = 1; $i < count($dates); $i++) {
            $gaps[] = (int) $dates[$i - 1]->diffInDays($dates[$i]);
        }

        $medianGap = $this->median($gaps);
        if ($medianGap < self::MIN_GAP_DAYS || $medianGap > self::MAX_GAP_DAYS) {
            return null;
        }

        $period = $this->snapToBucket($medianGap);
        $stability = $this->stability($gaps, $medianGap);

        if ($stability < self::MIN_STABILITY) {
            return null;
        }

        $amount = (int) $this->median($amounts);
        $lastSeen = $dates[count($dates) - 1];
        $nextDue = $lastSeen->addDays($period);

        return new Recurrence(
            categoryId: $group['category_id'],
            categoryName: $group['name'],
            type: $group['type'],
            amountMinor: $amount,
            currency: $group['currency'],
            periodDays: $period,
            confidence: round($stability, 3),
            lastSeenOn: $lastSeen,
            nextDueOn: $nextDue,
            observations: count($rows),
        );
    }

    private function snapToBucket(float $value): int
    {
        $bestBucket = self::PERIOD_BUCKETS[0];
        $bestDistance = PHP_FLOAT_MAX;

        foreach (self::PERIOD_BUCKETS as $bucket) {
            $distance = abs($value - $bucket);
            if ($distance < $bestDistance) {
                $bestDistance = $distance;
                $bestBucket = $bucket;
            }
        }

        return $bestBucket;
    }

    /**
     * @param  list<int|float>  $values
     */
    private function median(array $values): float
    {
        sort($values);
        $count = count($values);

        if ($count === 0) {
            return 0.0;
        }

        $middle = (int) floor($count / 2);

        if ($count % 2 === 1) {
            return (float) $values[$middle];
        }

        return ((float) $values[$middle - 1] + (float) $values[$middle]) / 2.0;
    }

    /**
     * @param  list<int>  $gaps
     */
    private function stability(array $gaps, float $median): float
    {
        if ($median <= 0 || $gaps === []) {
            return 0.0;
        }

        $absDevSum = 0.0;
        foreach ($gaps as $gap) {
            $absDevSum += abs($gap - $median);
        }

        $meanAbsDev = $absDevSum / count($gaps);

        return max(0.0, 1.0 - ($meanAbsDev / $median));
    }
}
