<?php

declare(strict_types=1);

namespace Modules\Transaction\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Category\Models\Category;
use Modules\Company\Models\Company;
use Modules\Transaction\Models\Transaction;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'category_id' => Category::factory(),
            'created_by_user_id' => User::factory(),
            'type' => Transaction::TYPE_EXPENSE,
            // Default 100 000 so'm in tiyin.
            'amount_minor' => fake()->numberBetween(100, 50_000) * 10_000,
            'currency' => 'UZS',
            'original_amount_minor' => null,
            'original_currency' => null,
            'fx_rate' => null,
            'occurred_on' => fake()->dateTimeBetween('-90 days', 'now')->format('Y-m-d'),
            'note' => fake()->optional()->sentence(),
            'source' => Transaction::SOURCE_DASHBOARD,
            'source_meta' => null,
        ];
    }

    public function income(): static
    {
        return $this->state(fn () => ['type' => Transaction::TYPE_INCOME]);
    }

    public function expense(): static
    {
        return $this->state(fn () => ['type' => Transaction::TYPE_EXPENSE]);
    }

    public function forCompany(Company $company): static
    {
        return $this->state(fn () => ['company_id' => $company->id]);
    }

    public function inCategory(Category $category): static
    {
        return $this->state(fn () => [
            'category_id' => $category->id,
            'type' => $category->type,
        ]);
    }

    public function fromBot(): static
    {
        return $this->state(fn () => ['source' => Transaction::SOURCE_BOT]);
    }
}
