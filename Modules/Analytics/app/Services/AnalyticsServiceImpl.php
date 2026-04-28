<?php

declare(strict_types=1);

namespace Modules\Analytics\Services;

use App\Support\Data\DatePeriod;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Analytics\Services\Contracts\AnalyticsService;
use Modules\Company\Models\Company;

final class AnalyticsServiceImpl implements AnalyticsService
{
    public function totalsForPeriod(Company $company, string $type, DatePeriod $period): Money
    {
        /** @var int|null $sum */
        $sum = DB::table('transactions')
            ->whereNull('deleted_at')
            ->where('company_id', $company->id)
            ->where('type', $type)
            ->whereBetween('occurred_on', [$period->fromDate(), $period->toDate()])
            ->sum('amount_minor');

        return Money::fromMinor((int) ($sum ?? 0), $company->default_currency);
    }

    public function breakdownByCategory(Company $company, DatePeriod $period, ?string $type = null): Collection
    {
        $query = DB::table('transactions as t')
            ->join('categories as c', 'c.id', '=', 't.category_id')
            ->whereNull('t.deleted_at')
            ->where('t.company_id', $company->id)
            ->whereBetween('t.occurred_on', [$period->fromDate(), $period->toDate()])
            ->select([
                't.category_id',
                'c.name as category_name',
                't.type',
                'c.color',
                DB::raw('SUM(t.amount_minor) as total_minor'),
                DB::raw('COUNT(t.id) as transaction_count'),
            ])
            ->groupBy('t.category_id', 'c.name', 't.type', 'c.color')
            ->orderByDesc('total_minor');

        if ($type !== null) {
            $query->where('t.type', $type);
        }

        /** @var Collection<int, object{category_id: int, category_name: string, type: string, color: ?string, total_minor: int, transaction_count: int}> $rows */
        $rows = $query->get()->map(static fn (object $row): object => (object) [
            'category_id' => (int) $row->category_id,
            'category_name' => (string) $row->category_name,
            'type' => (string) $row->type,
            'color' => $row->color !== null ? (string) $row->color : null,
            'total_minor' => (int) $row->total_minor,
            'transaction_count' => (int) $row->transaction_count,
        ]);

        return $rows;
    }

    public function comparePeriodOverPeriod(Company $company, string $type, DatePeriod $current, DatePeriod $previous): array
    {
        $currentTotal = $this->totalsForPeriod($company, $type, $current);
        $previousTotal = $this->totalsForPeriod($company, $type, $previous);

        $delta = $currentTotal->minor - $previousTotal->minor;
        $deltaPct = $previousTotal->minor !== 0
            ? round(($delta / $previousTotal->minor) * 100, 2)
            : null;

        return [
            'current' => $currentTotal,
            'previous' => $previousTotal,
            'delta_minor' => $delta,
            'delta_pct' => $deltaPct,
        ];
    }
}
