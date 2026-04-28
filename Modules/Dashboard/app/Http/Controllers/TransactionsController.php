<?php

declare(strict_types=1);

namespace Modules\Dashboard\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Category\Services\Contracts\CategoryService;
use Modules\Transaction\Services\Contracts\TransactionService;

final class TransactionsController
{
    public function __construct(
        private readonly TransactionService $transactions,
        private readonly CategoryService $categories,
    ) {}

    public function index(Request $request): View
    {
        $company = $request->user()->currentCompany;
        if ($company === null) {
            return view('dashboard::pages.no-company');
        }

        $filters = $request->validate([
            'search' => 'nullable|string|max:100',
            'type' => 'nullable|in:income,expense',
            'category_id' => 'nullable|integer',
            'range' => 'nullable|in:today,this_week,this_month,last_month,this_quarter,this_year,custom',
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
        ]);

        return view('dashboard::pages.transactions', [
            'transactions' => $this->transactions->paginateForCompany($company, $filters, 25),
            'categories' => $this->categories->forCompany($company),
            'filters' => $filters,
        ]);
    }
}
