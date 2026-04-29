<?php

declare(strict_types=1);

namespace Modules\Transaction\Database\Seeders;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Modules\Category\Models\Category;
use Modules\Transaction\Models\Transaction;

class TransactionDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        /** @var User|null $owner */
        $owner = User::query()
            ->where('phone', '+998994288038')
            ->orWhere('email', 'owner@demo.uz')
            ->first();
        if ($owner === null || $owner->current_company_id === null) {
            return;
        }

        $companyId = $owner->current_company_id;

        $expenseCategoryIds = Category::query()
            ->withoutGlobalScopes()
            ->where('type', Category::TYPE_EXPENSE)
            ->whereNull('company_id')
            ->pluck('id')
            ->all();

        $incomeCategoryIds = Category::query()
            ->withoutGlobalScopes()
            ->where('type', Category::TYPE_INCOME)
            ->whereNull('company_id')
            ->pluck('id')
            ->all();

        if ($expenseCategoryIds === [] || $incomeCategoryIds === []) {
            return;
        }

        // ~30 demo transactions across 90 days. Skewed toward expenses for realism.
        $today = CarbonImmutable::now();
        for ($i = 0; $i < 30; $i++) {
            $isExpense = $i % 4 !== 0; // 75% expenses
            $type = $isExpense ? Transaction::TYPE_EXPENSE : Transaction::TYPE_INCOME;
            $categoryId = $isExpense
                ? $expenseCategoryIds[array_rand($expenseCategoryIds)]
                : $incomeCategoryIds[array_rand($incomeCategoryIds)];

            // Amounts in tiyin: 50 000 — 5 000 000 so'm range.
            $amountMinor = random_int(50, 5_000) * 100_000;

            Transaction::create([
                'company_id' => $companyId,
                'category_id' => $categoryId,
                'created_by_user_id' => $owner->id,
                'type' => $type,
                'amount_minor' => $amountMinor,
                'currency' => 'UZS',
                'occurred_on' => $today->subDays(random_int(0, 89))->toDateString(),
                'note' => null,
                'source' => Transaction::SOURCE_DASHBOARD,
            ]);
        }
    }
}
