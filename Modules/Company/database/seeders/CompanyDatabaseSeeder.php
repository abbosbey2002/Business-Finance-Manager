<?php

declare(strict_types=1);

namespace Modules\Company\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Company\Services\Contracts\CompanyService;

class CompanyDatabaseSeeder extends Seeder
{
    public function __construct(private readonly CompanyService $companies) {}

    public function run(): void
    {
        /** @var User|null $owner */
        $owner = User::query()->where('email', 'owner@demo.uz')->first();
        if ($owner === null) {
            return;
        }

        if ($owner->current_company_id !== null) {
            return; // Already seeded.
        }

        $this->companies->createForOwner($owner, 'Demo Savdo MChJ');
    }
}
