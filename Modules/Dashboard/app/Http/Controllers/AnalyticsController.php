<?php

declare(strict_types=1);

namespace Modules\Dashboard\Http\Controllers;

use App\Support\Data\DatePeriod;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\Analytics\Services\Contracts\AnalyticsService;
use Modules\Transaction\Models\Transaction;

final class AnalyticsController
{
    public function __construct(private readonly AnalyticsService $analytics) {}

    public function __invoke(Request $request): View
    {
        $company = $request->user()->currentCompany;
        if ($company === null) {
            return view('dashboard::pages.no-company');
        }

        // 90-day window for the cash-flow line chart.
        $period = DatePeriod::of(
            CarbonImmutable::now()->subDays(89),
            CarbonImmutable::now(),
        );

        // Daily income / expense series for ApexCharts.
        $rows = DB::table('transactions')
            ->whereNull('deleted_at')
            ->where('company_id', $company->id)
            ->whereBetween('occurred_on', [$period->fromDate(), $period->toDate()])
            ->groupBy('occurred_on', 'type')
            ->select('occurred_on', 'type', DB::raw('SUM(amount_minor) as total_minor'))
            ->orderBy('occurred_on')
            ->get();

        $series = [
            'income' => [],
            'expense' => [],
        ];
        foreach ($rows as $row) {
            $series[$row->type][] = [
                'date' => (string) $row->occurred_on,
                'total_minor' => (int) $row->total_minor,
            ];
        }

        $breakdown = $this->analytics->breakdownByCategory(
            $company,
            $period,
            Transaction::TYPE_EXPENSE,
        );

        return view('dashboard::pages.analytics', [
            'company' => $company,
            'period' => $period,
            'series' => $series,
            'breakdown' => $breakdown,
            'currency' => $company->default_currency,
        ]);
    }
}
