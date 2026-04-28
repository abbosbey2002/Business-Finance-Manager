<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Auth\Database\Seeders\AuthDatabaseSeeder;
use Modules\Category\Database\Seeders\CategoryDatabaseSeeder;
use Modules\Company\Database\Seeders\CompanyDatabaseSeeder;
use Modules\Transaction\Database\Seeders\TransactionDatabaseSeeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AuthDatabaseSeeder::class,
            CategoryDatabaseSeeder::class,    // system defaults first
            CompanyDatabaseSeeder::class,
            TransactionDatabaseSeeder::class,
        ]);
    }
}
