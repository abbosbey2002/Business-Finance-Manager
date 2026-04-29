<?php

declare(strict_types=1);

namespace Modules\Forecast\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Company\Models\Company;
use Modules\Forecast\Models\ForecastThreshold;

class ForecastDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Seed a baseline threshold (zero) for every existing company so the
        // daily job has something to watch on day one. Companies created
        // later get a row from CompanyService once we wire that up.
        Company::query()->each(function (Company $company): void {
            ForecastThreshold::query()->updateOrCreate(
                ['company_id' => $company->id],
                [
                    'min_balance_minor' => (int) config('forecast.default_min_balance_minor', 0),
                    'horizon_days' => (int) config('forecast.horizon_days', 30),
                    'notify_within_days' => (int) config('forecast.notify_within_days', 14),
                    'is_active' => true,
                ],
            );
        });
    }
}
