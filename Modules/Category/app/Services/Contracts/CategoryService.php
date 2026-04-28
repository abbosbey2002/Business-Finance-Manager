<?php

declare(strict_types=1);

namespace Modules\Category\Services\Contracts;

use Illuminate\Support\Collection;
use Modules\Category\Models\Category;
use Modules\Company\Models\Company;

interface CategoryService
{
    /**
     * All categories visible to the company: system defaults (company_id IS NULL)
     * unioned with the company's custom categories. Archived rows excluded.
     *
     * @return Collection<int, Category>
     */
    public function forCompany(Company $company, ?string $type = null): Collection;

    public function createCustom(
        Company $company,
        string $type,
        string $name,
        ?string $color = null,
        ?string $icon = null,
    ): Category;

    public function archive(Category $category): void;

    /**
     * Seed the system default expense + income categories (per QUESTIONS.md Q4)
     * with uz/ru/en translations into `category_translations`. Idempotent —
     * running twice is safe.
     */
    public function seedDefaultsForCompany(Company $company): void;

    /**
     * One-time, application-wide seeder of the system default categories
     * (company_id IS NULL). Run from CategoryDatabaseSeeder. Idempotent.
     */
    public function seedSystemDefaults(): void;
}
