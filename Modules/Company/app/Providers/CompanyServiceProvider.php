<?php

declare(strict_types=1);

namespace Modules\Company\Providers;

use Modules\Company\Services\CompanyServiceImpl;
use Modules\Company\Services\Contracts\CompanyService;
use Nwidart\Modules\Support\ModuleServiceProvider;

class CompanyServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Company';

    protected string $nameLower = 'company';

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

        $this->app->bind(CompanyService::class, CompanyServiceImpl::class);
    }
}
