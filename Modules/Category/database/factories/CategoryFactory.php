<?php

declare(strict_types=1);

namespace Modules\Category\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Category\Models\Category;
use Modules\Company\Models\Company;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->word();

        return [
            'company_id' => Company::factory(),
            'parent_id' => null,
            'type' => Category::TYPE_EXPENSE,
            'name' => Str::ucfirst($name),
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'color' => fake()->hexColor(),
            'icon' => null,
            'is_system' => false,
            'is_archived' => false,
            'sort_order' => 0,
        ];
    }

    public function income(): static
    {
        return $this->state(fn () => ['type' => Category::TYPE_INCOME]);
    }

    public function expense(): static
    {
        return $this->state(fn () => ['type' => Category::TYPE_EXPENSE]);
    }

    public function system(): static
    {
        return $this->state(fn () => ['company_id' => null, 'is_system' => true]);
    }

    public function custom(): static
    {
        return $this->state(fn () => ['is_system' => false]);
    }

    public function archived(): static
    {
        return $this->state(fn () => ['is_archived' => true]);
    }
}
