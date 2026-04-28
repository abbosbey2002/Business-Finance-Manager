<?php

declare(strict_types=1);

namespace Modules\Category\Providers;

use Modules\Category\Services\CategoryServiceImpl;
use Modules\Category\Services\Contracts\CategoryService;
use Nwidart\Modules\Support\ModuleServiceProvider;

class CategoryServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Category';

    protected string $nameLower = 'category';

    /**
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->bind(CategoryService::class, CategoryServiceImpl::class);
    }
}
