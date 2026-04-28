<?php

declare(strict_types=1);

namespace Modules\Company\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Company\Models\Company;
use Modules\Company\Models\CompanyMember;

/**
 * @extends Factory<CompanyMember>
 */
class CompanyMemberFactory extends Factory
{
    protected $model = CompanyMember::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'user_id' => User::factory(),
            'role' => CompanyMember::ROLE_STAFF,
            'invited_by_user_id' => null,
            'invited_at' => null,
            'joined_at' => now(),
        ];
    }

    public function owner(): static
    {
        return $this->state(fn () => ['role' => CompanyMember::ROLE_OWNER]);
    }

    public function accountant(): static
    {
        return $this->state(fn () => ['role' => CompanyMember::ROLE_ACCOUNTANT]);
    }
}
