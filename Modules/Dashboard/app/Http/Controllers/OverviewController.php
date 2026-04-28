<?php

declare(strict_types=1);

namespace Modules\Dashboard\Http\Controllers;

use App\Support\Data\DatePeriod;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Analytics\Services\Contracts\AnalyticsService;
use Modules\Transaction\Models\Transaction;
use Modules\Transaction\Services\Contracts\TransactionService;

final class OverviewController
{
    public function __construct(
        private readonly AnalyticsService $analytics,
        private readonly TransactionService $transactions,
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

        return view('dashboard::pages.overview', [
            'company' => $company,
            'income' => $income,
            'expense' => $expense,
            'net_current' => $netCurrent,
            'net_previous' => $netPrevious,
            'breakdown' => $breakdown,
            'recent' => $recent,
            'currency' => $company->default_currency,
        ]);
    }
}
