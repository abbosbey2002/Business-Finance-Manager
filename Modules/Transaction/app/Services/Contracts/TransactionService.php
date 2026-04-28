<?php

declare(strict_types=1);

namespace Modules\Transaction\Services\Contracts;

use App\Models\User;
use App\Support\Data\CreateTransactionData;
use App\Support\Data\UpdateTransactionData;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\Company\Models\Company;
use Modules\Transaction\Models\Transaction;

interface TransactionService
{
    /**
     * Filter keys: search (string, note ILIKE), type ('income'|'expense'),
     * category_id (int), source ('bot'|'dashboard'|'import'),
     * range ('today'|'this_week'|'this_month'|'last_month'|'this_quarter'|'this_year'|'custom'),
     * from (Y-m-d), to (Y-m-d) — both required when range='custom'.
     *
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Transaction>
     */
    public function paginateForCompany(Company $company, array $filters = [], int $perPage = 25): LengthAwarePaginator;

    public function findForCompanyOrFail(Company $company, int $id): Transaction;

    public function create(Company $company, User $actor, CreateTransactionData $data): Transaction;

    public function update(Transaction $transaction, User $actor, UpdateTransactionData $data): Transaction;

    public function delete(Transaction $transaction, User $actor, ?string $reason = null): void;

    public function restore(Transaction $transaction, User $actor): void;
}
