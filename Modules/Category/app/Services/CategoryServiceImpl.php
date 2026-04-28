<?php

declare(strict_types=1);

namespace Modules\Category\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Category\Models\Category;
use Modules\Category\Models\CategoryTranslation;
use Modules\Category\Services\Contracts\CategoryService;
use Modules\Company\Models\Company;

final class CategoryServiceImpl implements CategoryService
{
    /**
     * Default expense categories (Uzbek-Latin canonical name, color, icon).
     * Translations live in {@see self::TRANSLATIONS}.
     *
     * @var list<array{slug: string, name: string, color: string, icon: string}>
     */
    private const DEFAULT_EXPENSE = [
        ['slug' => 'logistika',         'name' => 'Logistika',         'color' => '#465fff', 'icon' => 'truck'],
        ['slug' => 'ish-haqi',          'name' => 'Ish haqi',          'color' => '#9333ea', 'icon' => 'users'],
        ['slug' => 'ijara',             'name' => 'Ijara',             'color' => '#0ea5e9', 'icon' => 'building'],
        ['slug' => 'kommunal',          'name' => 'Kommunal',          'color' => '#22c55e', 'icon' => 'bolt'],
        ['slug' => 'marketing',         'name' => 'Marketing',         'color' => '#f59e0b', 'icon' => 'megaphone'],
        ['slug' => 'soliq',             'name' => 'Soliq',             'color' => '#ef4444', 'icon' => 'receipt'],
        ['slug' => 'mahsulot-xaridi',   'name' => 'Mahsulot xaridi',   'color' => '#14b8a6', 'icon' => 'shopping-bag'],
        ['slug' => 'texnika',           'name' => 'Texnika',           'color' => '#64748b', 'icon' => 'cpu'],
        ['slug' => 'bank-komissiyasi',  'name' => 'Bank komissiyasi',  'color' => '#a855f7', 'icon' => 'credit-card'],
        ['slug' => 'mehmondostlik',     'name' => "Mehmondo'stlik",    'color' => '#ec4899', 'icon' => 'cup'],
        ['slug' => 'boshqa-xarajat',    'name' => 'Boshqa',            'color' => '#94a3b8', 'icon' => 'dots'],
    ];

    /**
     * Default income categories.
     *
     * @var list<array{slug: string, name: string, color: string, icon: string}>
     */
    private const DEFAULT_INCOME = [
        ['slug' => 'sotuvlar',         'name' => 'Sotuvlar',         'color' => '#10b981', 'icon' => 'cart'],
        ['slug' => 'xizmatlar',        'name' => 'Xizmatlar',        'color' => '#06b6d4', 'icon' => 'gear'],
        ['slug' => 'investitsiya',     'name' => 'Investitsiya',     'color' => '#6366f1', 'icon' => 'trending-up'],
        ['slug' => 'qarz-qaytishi',    'name' => 'Qarz qaytishi',    'color' => '#f97316', 'icon' => 'arrow-uturn-left'],
        ['slug' => 'boshqa-daromad',   'name' => 'Boshqa daromad',   'color' => '#84cc16', 'icon' => 'plus-circle'],
    ];

    /**
     * Translations for default category slugs.
     *
     * @var array<string, array{uz: string, ru: string, en: string}>
     */
    private const TRANSLATIONS = [
        'logistika' => ['uz' => 'Logistika',          'ru' => 'Логистика',         'en' => 'Logistics'],
        'ish-haqi' => ['uz' => 'Ish haqi',           'ru' => 'Зарплата',          'en' => 'Payroll'],
        'ijara' => ['uz' => 'Ijara',              'ru' => 'Аренда',            'en' => 'Rent'],
        'kommunal' => ['uz' => 'Kommunal',           'ru' => 'Коммунальные',      'en' => 'Utilities'],
        'marketing' => ['uz' => 'Marketing',          'ru' => 'Маркетинг',         'en' => 'Marketing'],
        'soliq' => ['uz' => 'Soliq',              'ru' => 'Налоги',            'en' => 'Taxes'],
        'mahsulot-xaridi' => ['uz' => 'Mahsulot xaridi',    'ru' => 'Закупка товаров',   'en' => 'Inventory'],
        'texnika' => ['uz' => 'Texnika',            'ru' => 'Оборудование',      'en' => 'Equipment'],
        'bank-komissiyasi' => ['uz' => 'Bank komissiyasi',   'ru' => 'Банковские сборы',  'en' => 'Bank fees'],
        'mehmondostlik' => ['uz' => "Mehmondo'stlik",     'ru' => 'Гостеприимство',    'en' => 'Hospitality'],
        'boshqa-xarajat' => ['uz' => 'Boshqa',             'ru' => 'Прочее',            'en' => 'Other'],
        'sotuvlar' => ['uz' => 'Sotuvlar',           'ru' => 'Продажи',           'en' => 'Sales'],
        'xizmatlar' => ['uz' => 'Xizmatlar',          'ru' => 'Услуги',            'en' => 'Services'],
        'investitsiya' => ['uz' => 'Investitsiya',       'ru' => 'Инвестиции',        'en' => 'Investments'],
        'qarz-qaytishi' => ['uz' => 'Qarz qaytishi',      'ru' => 'Возврат долга',     'en' => 'Loan repayment'],
        'boshqa-daromad' => ['uz' => 'Boshqa daromad',     'ru' => 'Прочий доход',      'en' => 'Other income'],
    ];

    public function forCompany(Company $company, ?string $type = null): Collection
    {
        $query = Category::query()
            ->withoutGlobalScopes()
            ->where(function ($q) use ($company): void {
                $q->whereNull('company_id')->orWhere('company_id', $company->id);
            })
            ->where('is_archived', false);

        if ($type !== null) {
            $query->where('type', $type);
        }

        /** @var Collection<int, Category> $rows */
        $rows = $query
            ->orderBy('sort_order')
            ->orderBy('name')
            ->with('translations')
            ->get();

        return $rows;
    }

    public function createCustom(
        Company $company,
        string $type,
        string $name,
        ?string $color = null,
        ?string $icon = null,
    ): Category {
        return Category::create([
            'company_id' => $company->id,
            'type' => $type,
            'name' => $name,
            'slug' => $this->uniqueSlug($company, $type, $name),
            'color' => $color,
            'icon' => $icon,
            'is_system' => false,
            'is_archived' => false,
            'sort_order' => 1000,
        ]);
    }

    public function archive(Category $category): void
    {
        $category->forceFill(['is_archived' => true])->save();
    }

    public function seedDefaultsForCompany(Company $company): void
    {
        // For now, the default categories live as system rows (company_id IS NULL).
        // This method is reserved for future per-company customization (e.g. when
        // an industry preset is selected at onboarding). Today it's a no-op
        // beyond ensuring the system defaults exist.
        $this->seedSystemDefaults();
    }

    public function seedSystemDefaults(): void
    {
        DB::transaction(function (): void {
            foreach (self::DEFAULT_EXPENSE as $sort => $row) {
                $this->upsertSystemCategory(Category::TYPE_EXPENSE, $sort, $row);
            }
            foreach (self::DEFAULT_INCOME as $sort => $row) {
                $this->upsertSystemCategory(Category::TYPE_INCOME, $sort, $row);
            }
        });
    }

    /**
     * @param  array{slug: string, name: string, color: string, icon: string}  $row
     */
    private function upsertSystemCategory(string $type, int $sort, array $row): void
    {
        /** @var Category $category */
        $category = Category::query()->withoutGlobalScopes()->updateOrCreate(
            ['company_id' => null, 'type' => $type, 'slug' => $row['slug']],
            [
                'name' => $row['name'],
                'color' => $row['color'],
                'icon' => $row['icon'],
                'is_system' => true,
                'is_archived' => false,
                'sort_order' => $sort,
            ],
        );

        foreach (self::TRANSLATIONS[$row['slug']] as $locale => $translated) {
            CategoryTranslation::query()->updateOrCreate(
                ['category_id' => $category->id, 'locale' => $locale],
                ['name' => $translated],
            );
        }
    }

    private function uniqueSlug(Company $company, string $type, string $name): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'category';
        }
        $candidate = $base;
        $suffix = 1;

        while (Category::query()
            ->withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('type', $type)
            ->where('slug', $candidate)
            ->exists()) {
            $candidate = $base.'-'.$suffix++;
        }

        return $candidate;
    }
}
