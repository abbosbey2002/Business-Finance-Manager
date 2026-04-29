<?php

declare(strict_types=1);

namespace Modules\Dashboard\Http\Controllers;

use App\Support\Data\CreateTransactionData;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use Modules\Category\Services\Contracts\CategoryService;
use Modules\Transaction\Models\Transaction;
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
            'source' => 'nullable|in:bot,dashboard,import',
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

    public function store(Request $request): JsonResponse
    {
        $company = $request->user()->currentCompany;
        if ($company === null) {
            return response()->json([
                'ok' => false,
                'message' => __('dashboard::dashboard.errors.no_company'),
            ], 422);
        }

        $data = $request->validate([
            'type' => 'required|in:income,expense',
            'category_id' => 'required|integer',
            'amount' => 'required|string|max:30',
            'occurred_on' => 'nullable|date',
            'note' => 'nullable|string|max:500',
        ]);

        // Tenancy: the requested category must be visible to this company
        // (system default with company_id IS NULL OR company_id = current).
        $allowedIds = $this->categories->forCompany($company)->pluck('id')->all();
        if (! in_array((int) $data['category_id'], $allowedIds, true)) {
            return response()->json([
                'ok' => false,
                'message' => __('dashboard::dashboard.errors.invalid_category'),
            ], 422);
        }

        try {
            $money = Money::parse((string) $data['amount'], $company->default_currency);
        } catch (InvalidArgumentException) {
            return response()->json([
                'ok' => false,
                'message' => __('dashboard::dashboard.errors.invalid_amount'),
            ], 422);
        }

        if ($money->minor <= 0) {
            return response()->json([
                'ok' => false,
                'message' => __('dashboard::dashboard.errors.invalid_amount'),
            ], 422);
        }

        $payload = new CreateTransactionData(
            type: (string) $data['type'],
            categoryId: (int) $data['category_id'],
            amount: $money,
            occurredOn: isset($data['occurred_on'])
                ? CarbonImmutable::parse((string) $data['occurred_on'])
                : CarbonImmutable::now($company->timezone ?: 'UTC'),
            note: $data['note'] ?? null,
            source: Transaction::SOURCE_DASHBOARD,
        );

        $tx = $this->transactions->create($company, $request->user(), $payload);

        return response()->json([
            'ok' => true,
            'transaction' => [
                'id' => $tx->id,
                'amount_formatted' => Money::fromMinor((int) $tx->amount_minor, (string) $tx->currency)->format(),
            ],
            'message' => __('dashboard::dashboard.transactions.toast.created'),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $company = $request->user()->currentCompany;
        if ($company === null) {
            return response()->json(['ok' => false], 422);
        }

        $tx = $this->transactions->findForCompanyOrFail($company, $id);
        $this->transactions->delete($tx, $request->user(), 'dashboard.delete');

        return response()->json([
            'ok' => true,
            'id' => $id,
            'message' => __('dashboard::dashboard.transactions.toast.deleted'),
        ]);
    }

    public function restore(Request $request, int $id): JsonResponse
    {
        $company = $request->user()->currentCompany;
        if ($company === null) {
            return response()->json(['ok' => false], 422);
        }

        $tx = Transaction::query()
            ->withoutGlobalScopes()
            ->withTrashed()
            ->where('company_id', $company->id)
            ->findOrFail($id);

        $this->transactions->restore($tx, $request->user());

        return response()->json([
            'ok' => true,
            'id' => $id,
            'message' => __('dashboard::dashboard.transactions.toast.restored'),
        ]);
    }
}
