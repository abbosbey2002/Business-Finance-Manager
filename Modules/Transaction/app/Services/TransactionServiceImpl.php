<?php

declare(strict_types=1);

namespace Modules\Transaction\Services;

use App\Models\User;
use App\Support\Data\CreateTransactionData;
use App\Support\Data\DatePeriod;
use App\Support\Data\UpdateTransactionData;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Modules\Company\Models\Company;
use Modules\Transaction\Models\Transaction;
use Modules\Transaction\Models\TransactionEdit;
use Modules\Transaction\Services\Contracts\TransactionService;

final class TransactionServiceImpl implements TransactionService
{
    public function paginateForCompany(Company $company, array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        $query = Transaction::query()
            ->withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->with(['category', 'creator']);

        if (! empty($filters['search'])) {
            $query->where('note', 'ilike', '%'.$filters['search'].'%');
        }

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', (int) $filters['category_id']);
        }

        if (! empty($filters['source'])) {
            $query->where('source', $filters['source']);
        }

        $period = $this->resolvePeriod($filters);
        if ($period !== null) {
            $query->whereBetween('occurred_on', [$period->fromDate(), $period->toDate()]);
        }

        return $query
            ->orderByDesc('occurred_on')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function findForCompanyOrFail(Company $company, int $id): Transaction
    {
        /** @var Transaction|null $tx */
        $tx = Transaction::query()
            ->withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->find($id);

        if ($tx === null) {
            throw (new ModelNotFoundException)->setModel(Transaction::class, [$id]);
        }

        return $tx;
    }

    public function create(Company $company, User $actor, CreateTransactionData $data): Transaction
    {
        return DB::transaction(function () use ($company, $actor, $data): Transaction {
            $tx = Transaction::create([
                'company_id' => $company->id,
                'category_id' => $data->categoryId,
                'created_by_user_id' => $actor->id,
                'type' => $data->type,
                'amount_minor' => $data->amount->minor,
                'currency' => $data->amount->currency,
                'original_amount_minor' => $data->original?->minor,
                'original_currency' => $data->original?->currency,
                'fx_rate' => $data->fxRate,
                'occurred_on' => $data->occurredOn->toDateString(),
                'note' => $data->note,
                'source' => $data->source,
                'source_meta' => $data->sourceMeta,
            ]);

            TransactionEdit::create([
                'transaction_id' => $tx->id,
                'edited_by_user_id' => $actor->id,
                'action' => 'created',
                'changes' => $tx->only([
                    'type', 'category_id', 'amount_minor', 'currency',
                    'occurred_on', 'note', 'source',
                ]),
            ]);

            return $tx->fresh(['category', 'creator']) ?? $tx;
        });
    }

    public function update(Transaction $transaction, User $actor, UpdateTransactionData $data): Transaction
    {
        return DB::transaction(function () use ($transaction, $actor, $data): Transaction {
            $changes = $data->changes();
            if ($changes === []) {
                return $transaction;
            }

            $before = $transaction->only(array_keys($changes));
            $transaction->forceFill($changes)->save();

            TransactionEdit::create([
                'transaction_id' => $transaction->id,
                'edited_by_user_id' => $actor->id,
                'action' => 'updated',
                'changes' => ['before' => $before, 'after' => $changes],
                'reason' => $data->reason,
            ]);

            return $transaction->fresh(['category', 'creator']) ?? $transaction;
        });
    }

    public function delete(Transaction $transaction, User $actor, ?string $reason = null): void
    {
        DB::transaction(function () use ($transaction, $actor, $reason): void {
            $transaction->delete();

            TransactionEdit::create([
                'transaction_id' => $transaction->id,
                'edited_by_user_id' => $actor->id,
                'action' => 'deleted',
                'changes' => [],
                'reason' => $reason,
            ]);
        });
    }

    public function restore(Transaction $transaction, User $actor): void
    {
        DB::transaction(function () use ($transaction, $actor): void {
            $transaction->restore();

            TransactionEdit::create([
                'transaction_id' => $transaction->id,
                'edited_by_user_id' => $actor->id,
                'action' => 'restored',
                'changes' => [],
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function resolvePeriod(array $filters): ?DatePeriod
    {
        $range = $filters['range'] ?? null;
        if ($range === null || $range === '') {
            return null;
        }

        return match ($range) {
            'today' => DatePeriod::today(),
            'this_week' => DatePeriod::thisWeek(),
            'this_month' => DatePeriod::thisMonth(),
            'last_month' => DatePeriod::lastMonth(),
            'this_quarter' => DatePeriod::thisQuarter(),
            'this_year' => DatePeriod::thisYear(),
            'custom' => $this->customPeriod($filters),
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function customPeriod(array $filters): ?DatePeriod
    {
        if (empty($filters['from']) || empty($filters['to'])) {
            return null;
        }

        return DatePeriod::of(
            CarbonImmutable::parse((string) $filters['from']),
            CarbonImmutable::parse((string) $filters['to']),
        );
    }
}
