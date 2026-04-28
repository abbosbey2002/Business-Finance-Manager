<?php

declare(strict_types=1);

namespace Modules\Transaction\Providers;

use Modules\Transaction\Services\Contracts\TransactionService;
use Modules\Transaction\Services\TransactionServiceImpl;
use Nwidart\Modules\Support\ModuleServiceProvider;

class TransactionServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Transaction';

    protected string $nameLower = 'transaction';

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

        $this->app->bind(TransactionService::class, TransactionServiceImpl::class);
    }
}
