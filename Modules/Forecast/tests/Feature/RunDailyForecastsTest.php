<?php

declare(strict_types=1);

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Bot\Services\Contracts\TelegramClient;
use Modules\Bot\Tests\FakeTelegramClient;
use Modules\Category\Models\Category;
use Modules\Category\Services\Contracts\CategoryService;
use Modules\Company\Services\Contracts\CompanyService;
use Modules\Forecast\Jobs\RunDailyForecasts;
use Modules\Forecast\Models\ForecastAlert;
use Modules\Forecast\Models\ForecastThreshold;
use Modules\Forecast\Services\AlertMessageBuilder;
use Modules\Forecast\Services\Contracts\ForecastService;
use Modules\Transaction\Models\Transaction;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(CategoryService::class)->seedSystemDefaults();

    /** @var CompanyService $companies */
    $companies = app(CompanyService::class);
    $this->owner = User::factory()->create([
        'phone' => '+998901111111',
        'telegram_id' => '4242',
    ]);
    $this->company = $companies->createForOwner($this->owner, 'Acme');

    $this->fakeTelegram = new FakeTelegramClient;
    app()->instance(TelegramClient::class, $this->fakeTelegram);

    // Starting balance 400k, threshold 1m → breach on day 0.
    $income = Category::query()->withoutGlobalScopes()->where('type', 'income')->whereNull('company_id')->first();
    Transaction::create([
        'company_id' => $this->company->id,
        'category_id' => $income->id,
        'created_by_user_id' => $this->owner->id,
        'type' => 'income',
        'amount_minor' => 400_000,
        'currency' => 'UZS',
        'occurred_on' => CarbonImmutable::now()->toDateString(),
        'source' => 'dashboard',
    ]);

    $this->threshold = ForecastThreshold::create([
        'company_id' => $this->company->id,
        'min_balance_minor' => 1_000_000,
        'horizon_days' => 30,
        'notify_within_days' => 14,
        'is_active' => true,
    ]);
});

test('emits an alert and pushes Telegram when threshold is breached', function (): void {
    (new RunDailyForecasts)->handle(
        forecasts: app(ForecastService::class),
        messages: app(AlertMessageBuilder::class),
        telegram: $this->fakeTelegram,
    );

    expect(ForecastAlert::count())->toBe(1);
    $alert = ForecastAlert::first();
    expect($alert->company_id)->toBe($this->company->id)
        ->and($alert->projected_balance_minor)->toBe(400_000)
        ->and($alert->threshold_minor)->toBe(1_000_000)
        ->and($alert->sent_at)->not->toBeNull();

    expect($this->fakeTelegram->sent)->toHaveCount(1);
    expect($this->fakeTelegram->sent[0]['chat_id'])->toBe(4242);
    expect($this->fakeTelegram->sent[0]['text'])->toContain('Bashorat');
});

test('skips re-alerting within the throttle window', function (): void {
    // First run — emits the alert.
    (new RunDailyForecasts)->handle(
        forecasts: app(ForecastService::class),
        messages: app(AlertMessageBuilder::class),
        telegram: $this->fakeTelegram,
    );
    expect(ForecastAlert::count())->toBe(1);

    // Second run immediately — must not duplicate.
    (new RunDailyForecasts)->handle(
        forecasts: app(ForecastService::class),
        messages: app(AlertMessageBuilder::class),
        telegram: $this->fakeTelegram,
    );

    expect(ForecastAlert::count())->toBe(1);
    expect($this->fakeTelegram->sent)->toHaveCount(1);
});

test('does nothing when no breach is found', function (): void {
    $this->threshold->update(['min_balance_minor' => 0]); // can't dip below 0 with positive starting balance

    (new RunDailyForecasts)->handle(
        forecasts: app(ForecastService::class),
        messages: app(AlertMessageBuilder::class),
        telegram: $this->fakeTelegram,
    );

    expect(ForecastAlert::count())->toBe(0);
    expect($this->fakeTelegram->sent)->toBeEmpty();
});

test('inactive threshold is skipped', function (): void {
    $this->threshold->update(['is_active' => false]);

    (new RunDailyForecasts)->handle(
        forecasts: app(ForecastService::class),
        messages: app(AlertMessageBuilder::class),
        telegram: $this->fakeTelegram,
    );

    expect(ForecastAlert::count())->toBe(0);
});
