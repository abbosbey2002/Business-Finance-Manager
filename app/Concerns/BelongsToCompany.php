<?php

declare(strict_types=1);

namespace App\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Scope;
use Modules\Company\Models\Company;

/**
 * Multi-tenancy guard rail.
 *
 * Models using this trait have a `company_id` column. A global scope filters
 * every query by the currently authenticated user's `current_company_id` so
 * that even a forgotten `where('company_id', ...)` cannot leak data across
 * tenants. Services still pass `Company` explicitly — this is defense in depth,
 * not a substitute.
 *
 * The scope is **inert** when:
 *   - there is no authenticated user (CLI, queues, seeders, tests without acting user);
 *   - the user has no `current_company_id`;
 *   - the query has been opted out via `withoutCompanyScope()`.
 */
trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope(new class implements Scope
        {
            public function apply(Builder $builder, Model $model): void
            {
                $user = auth()->user();
                if ($user === null) {
                    return;
                }

                /** @var int|null $companyId */
                $companyId = $user->getAttribute('current_company_id');
                if ($companyId === null) {
                    return;
                }

                $builder->where($model->qualifyColumn('company_id'), $companyId);
            }
        });
    }

    public function company(): BelongsTo
    {
        /** @var Model $this */
        return $this->belongsTo(Company::class, 'company_id');
    }

    /**
     * Escape hatch: run a query without the company global scope.
     * Use only when the caller explicitly needs cross-tenant access (system
     * default categories, super-admin tools, background jobs that scope manually).
     *
     * @param  callable(Builder<static>): mixed  $callback
     */
    public static function withoutCompanyScope(callable $callback): mixed
    {
        return $callback(static::query()->withoutGlobalScopes());
    }
}
