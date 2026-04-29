<?php

declare(strict_types=1);

namespace Modules\Dashboard\Http\Controllers;

use App\Support\Data\DatePeriod;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\Analytics\Services\Contracts\AnalyticsService;
use Modules\Category\Services\Contracts\CategoryService;
use Modules\Forecast\Models\ForecastThreshold;
use Modules\Forecast\Services\AlertMessageBuilder;
use Modules\Forecast\Services\Contracts\ForecastService;
use Modules\Transaction\Models\Transaction;
use Modules\Transaction\Services\Contracts\TransactionService;
use Throwable;

final class OverviewController
{
    public function __construct(
        private readonly AnalyticsService $analytics,
        private readonly TransactionService $transactions,
        private readonly CategoryService $categories,
        private readonly ForecastService $forecasts,
        private readonly AlertMessageBuilder $alertMessages,
    ) {}

    public function __invoke(Request $request): View
    {
        $company = $request->user()->currentCompany;
        if ($company === null) {
            return view('dashboard::pages.no-company');
        }

        $thisMonth = DatePeriod::thisMonth();
        $lastMonth = DatePeriod::lastMonth();

        $income = $this->analytics->comparePeriodOverPeriod(
            $company,
            Transaction::TYPE_INCOME,
            $thisMonth,
            $lastMonth,
        );

        $expense = $this->analytics->comparePeriodOverPeriod(
            $company,
            Transaction::TYPE_EXPENSE,
            $thisMonth,
            $lastMonth,
        );

        $netCurrent = $income['current']->minor - $expense['current']->minor;
        $netPrevious = $income['previous']->minor - $expense['previous']->minor;

        $breakdown = $this->analytics->breakdownByCategory(
            $company,
            $thisMonth,
            Transaction::TYPE_EXPENSE,
        )->take(5);

        $recent = $this->transactions
            ->paginateForCompany($company, [], perPage: 8);

        // 30-day cash flow sparkline data — net (income - expense) per day.
        // Pre-aggregating in SQL keeps the view free of arithmetic.
        $sparkFrom = CarbonImmutable::now()->subDays(29)->startOfDay();
        $sparkTo = CarbonImmutable::now()->endOfDay();
        $rawSpark = DB::table('transactions')
            ->whereNull('deleted_at')
            ->where('company_id', $company->id)
            ->whereBetween('occurred_on', [$sparkFrom->toDateString(), $sparkTo->toDateString()])
            ->groupBy('occurred_on', 'type')
            ->select('occurred_on', 'type', DB::raw('SUM(amount_minor) as total_minor'))
            ->orderBy('occurred_on')
            ->get();

        $byDay = [];
        for ($i = 0; $i < 30; $i++) {
            $byDay[$sparkFrom->addDays($i)->toDateString()] = 0;
        }
        foreach ($rawSpark as $row) {
            $sign = $row->type === Transaction::TYPE_INCOME ? 1 : -1;
            $key = (string) $row->occurred_on;
            if (array_key_exists($key, $byDay)) {
                $byDay[$key] += $sign * (int) $row->total_minor;
            }
        }
        $sparkline = [];
        foreach ($byDay as $date => $netMinor) {
            $sparkline[] = ['date' => $date, 'net_minor' => $netMinor];
        }

        // Forecast widget — compute against the company's threshold (or zero if
        // none yet). Failure here must never break the overview, so we degrade
        // gracefully and let the widget render its error state.
        $threshold = ForecastThreshold::query()
            ->where('company_id', $company->id)
            ->first();

        $thresholdMinor = $threshold instanceof ForecastThreshold ? (int) $threshold->min_balance_minor : 0;

        $forecast = null;
        $forecastError = false;
        $forecastSummary = null;
        try {
            $forecast = $this->forecasts->project($company, 30, $thresholdMinor);
            $forecastSummary = $this->alertMessages->summary(
                $forecast,
                $thresholdMinor,
                app()->getLocale(),
            );
        } catch (Throwable) {
            $forecastError = true;
        }

        return view('dashboard::pages.overview', [
            'company' => $company,
            'income' => $income,
            'expense' => $expense,
            'net_current' => $netCurrent,
            'net_previous' => $netPrevious,
            'breakdown' => $breakdown,
            'recent' => $recent,
            'currency' => $company->default_currency,
            'forecast' => $forecast,
            'forecast_error' => $forecastError,
            'forecast_threshold' => $threshold,
            'forecast_summary' => $forecastSummary,
            'sparkline' => $sparkline,
            'quick_categories' => $this->categories->forCompany($company),
        ]);
    }
}
