<?php

declare(strict_types=1);

namespace Modules\Company\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Company\Models\Company;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    protected $model = Company::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'default_currency' => 'UZS',
            'timezone' => 'Asia/Tashkent',
            'settings' => null,
            'created_by_user_id' => User::factory(),
        ];
    }
}
