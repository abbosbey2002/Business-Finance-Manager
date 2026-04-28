<?php

declare(strict_types=1);

namespace Modules\Dashboard\Providers;

use Illuminate\Support\Facades\Blade;
use Nwidart\Modules\Support\ModuleServiceProvider;

class DashboardServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Dashboard';

    protected string $nameLower = 'dashboard';

    /**
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    public function boot(): void
    {
        parent::boot();

        $this->loadTranslationsFrom(module_path($this->name, 'lang'), $this->nameLower);

        // Register the module's Blade components under the `dashboard::` namespace
        // so views can use `<x-dashboard::kpi />`, `<x-dashboard::page-header />`, etc.
        Blade::componentNamespace(
            'Modules\\Dashboard\\View\\Components',
            'dashboard',
        );

        $componentsPath = module_path($this->name, 'Resources/views/components');
        if (is_dir($componentsPath)) {
            Blade::anonymousComponentPath($componentsPath, 'dashboard');
        }
    }
}
