<?php

declare(strict_types=1);

namespace Modules\Auth\Providers;

use Modules\Auth\Notifications\LogTelegramNotifier;
use Modules\Auth\Notifications\TelegramNotifier;
use Modules\Auth\Services\AuthServiceImpl;
use Modules\Auth\Services\Contracts\AuthService;
use Modules\Auth\Services\Contracts\DeviceSessionService;
use Modules\Auth\Services\DeviceSessionServiceImpl;
use Nwidart\Modules\Support\ModuleServiceProvider;

class AuthServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Auth';

    protected string $nameLower = 'auth';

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

        // Phase 5 swaps LogTelegramNotifier for the real TelegramBotNotifier
        // backed by irazasyed/telegram-bot-sdk. Until then, the stub keeps
        // the magic-link/2FA pipelines wired end-to-end.
        $this->app->bind(TelegramNotifier::class, LogTelegramNotifier::class);

        $this->app->bind(AuthService::class, AuthServiceImpl::class);
        $this->app->bind(DeviceSessionService::class, DeviceSessionServiceImpl::class);
    }

    public function boot(): void
    {
        parent::boot();

        $this->loadTranslationsFrom(module_path($this->name, 'lang'), $this->nameLower);
    }
}
