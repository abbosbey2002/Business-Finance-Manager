<?php

declare(strict_types=1);

namespace Modules\Forecast\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Modules\Forecast\Jobs\RunDailyForecasts;
use Modules\Forecast\Services\Contracts\ForecastService;
use Modules\Forecast\Services\Contracts\RecurringDetector;
use Modules\Forecast\Services\ForecastServiceImpl;
use Modules\Forecast\Services\RecurringDetectorImpl;
use Nwidart\Modules\Support\ModuleServiceProvider;

class ForecastServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Forecast';

    protected string $nameLower = 'forecast';

    /** @var string[] */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->bind(RecurringDetector::class, RecurringDetectorImpl::class);
        $this->app->bind(ForecastService::class, ForecastServiceImpl::class);
    }

    public function boot(): void
    {
        parent::boot();

        // Schedule the daily breach-watcher. Runs at 09:00 in the application
        // timezone — early enough that owners can react during the workday,
        // late enough that overnight payments are reflected. Skipped in
        // testing so the schedule registry stays empty for repeatable runs.
        if ($this->app->runningInConsole() && ! $this->app->environment('testing')) {
            $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
                $schedule->job(new RunDailyForecasts)
                    ->dailyAt('09:00')
                    ->name('forecast:daily-watch')
                    ->withoutOverlapping();
            });
        }
    }
}
