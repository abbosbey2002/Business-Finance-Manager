<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\Company\Services\Contracts\CompanyService;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'language' => 'uz',
            'timezone' => 'Asia/Tashkent',
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Persist a user, then build a fresh demo company owned by them via the
     * CompanyService. The company seat (current_company_id) is set automatically.
     */
    public function withCompany(?string $companyName = null): static
    {
        return $this->afterCreating(function (User $user) use ($companyName): void {
            /** @var CompanyService $companies */
            $companies = app(CompanyService::class);
            $companies->createForOwner($user, $companyName ?? fake()->company());
        });
    }
}
