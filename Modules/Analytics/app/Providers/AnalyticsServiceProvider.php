<?php

declare(strict_types=1);

namespace Modules\Analytics\Providers;

use Modules\Analytics\Services\AnalyticsServiceImpl;
use Modules\Analytics\Services\Contracts\AnalyticsService;
use Nwidart\Modules\Support\ModuleServiceProvider;

class AnalyticsServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Analytics';

    protected string $nameLower = 'analytics';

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

        $this->app->bind(AnalyticsService::class, AnalyticsServiceImpl::class);
    }
}
