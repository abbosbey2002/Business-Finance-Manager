<?php

declare(strict_types=1);

namespace Modules\Category\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Category\Services\Contracts\CategoryService;

class CategoryDatabaseSeeder extends Seeder
{
    public function __construct(private readonly CategoryService $categories) {}

    public function run(): void
    {
        $this->categories->seedSystemDefaults();
    }
}
