<?php

declare(strict_types=1);

namespace Modules\Company\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Company\Models\Company;
use Modules\Company\Models\CompanyInvitation;
use Modules\Company\Models\CompanyMember;

/**
 * @extends Factory<CompanyInvitation>
 */
class CompanyInvitationFactory extends Factory
{
    protected $model = CompanyInvitation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'email' => fake()->unique()->safeEmail(),
            'role' => CompanyMember::ROLE_STAFF,
            'token' => Str::random(48),
            'invited_by_user_id' => User::factory(),
            'expires_at' => now()->addDays(14),
            'accepted_at' => null,
        ];
    }

    public function expired(): static
    {
        return $this->state(fn () => ['expires_at' => now()->subDay()]);
    }
}
