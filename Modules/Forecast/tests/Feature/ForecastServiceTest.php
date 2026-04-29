<?php

declare(strict_types=1);

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Category\Models\Category;
use Modules\Category\Services\Contracts\CategoryService;
use Modules\Company\Services\Contracts\CompanyService;
use Modules\Forecast\Services\Contracts\ForecastService;
use Modules\Transaction\Models\Transaction;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(CategoryService::class)->seedSystemDefaults();

    $this->owner = User::factory()->create();
    $this->company = app(CompanyService::class)->createForOwner($this->owner, 'Acme');
    $this->service = app(ForecastService::class);

    $this->expenseCategories = Category::query()->withoutGlobalScopes()
        ->where('type', 'expense')
        ->whereNull('company_id')
        ->limit(2)
        ->get();
    $this->incomeCategory = Category::query()->withoutGlobalScopes()
        ->where('type', 'income')
        ->whereNull('company_id')
        ->first();
});

test('starting balance is sum of all-time income minus expense', function (): void {
    Transaction::create([
        'company_id' => $this->company->id,
        'category_id' => $this->incomeCategory->id,
        'created_by_user_id' => $this->owner->id,
        'type' => 'income',
        'amount_minor' => 10_000_000,
        'currency' => 'UZS',
        'occurred_on' => CarbonImmutable::now()->subDays(40)->toDateString(),
        'source' => 'dashboard',
    ]);
    Transaction::create([
        'company_id' => $this->company->id,
        'category_id' => $this->expenseCategories[0]->id,
        'created_by_user_id' => $this->owner->id,
        'type' => 'expense',
        'amount_minor' => 3_000_000,
        'currency' => 'UZS',
        'occurred_on' => CarbonImmutable::now()->subDays(20)->toDateString(),
        'source' => 'dashboard',
    ]);

    $forecast = $this->service->project($this->company, 30, 0);

    expect($forecast->startingBalanceMinor)->toBe(7_000_000);
    expect($forecast->points)->toHaveCount(31); // day 0 + 30 future
});

test('applies a recurring monthly rent across the horizon', function (): void {
    // Starting balance 10 mln.
    Transaction::create([
        'company_id' => $this->company->id,
        'category_id' => $this->incomeCategory->id,
        'created_by_user_id' => $this->owner->id,
        'type' => 'income',
        'amount_minor' => 10_000_000,
        'currency' => 'UZS',
        'occurred_on' => CarbonImmutable::now()->subDays(60)->toDateString(),
        'source' => 'dashboard',
    ]);
    // Three monthly rent payments of 2 mln each — last one was 2 days ago.
    foreach ([62, 32, 2] as $daysAgo) {
        Transaction::create([
            'company_id' => $this->company->id,
            'category_id' => $this->expenseCategories[0]->id,
            'created_by_user_id' => $this->owner->id,
            'type' => 'expense',
            'amount_minor' => 2_000_000,
            'currency' => 'UZS',
            'occurred_on' => CarbonImmutable::now()->subDays($daysAgo)->toDateString(),
            'source' => 'dashboard',
        ]);
    }

    // Starting: 10m - 3*2m = 4m. Next rent is in ~28 days → balance = 4m - 2m = 2m at horizon end.
    $forecast = $this->service->project($this->company, 35, 0);

    expect($forecast->startingBalanceMinor)->toBe(4_000_000);
    expect($forecast->recurrences)->toHaveCount(1);

    $endpoint = $forecast->points[count($forecast->points) - 1];
    expect($endpoint->expectedMinor)->toBe(2_000_000);
});

test('flags a breach when balance dips below threshold', function (): void {
    // Starting 1 mln, monthly expense 800k. Threshold 500k.
    Transaction::create([
        'company_id' => $this->company->id,
        'category_id' => $this->incomeCategory->id,
        'created_by_user_id' => $this->owner->id,
        'type' => 'income',
        'amount_minor' => 1_000_000,
        'currency' => 'UZS',
        'occurred_on' => CarbonImmutable::now()->subDays(60)->toDateString(),
        'source' => 'dashboard',
    ]);
    foreach ([62, 32, 2] as $daysAgo) {
        Transaction::create([
            'company_id' => $this->company->id,
            'category_id' => $this->expenseCategories[0]->id,
            'created_by_user_id' => $this->owner->id,
            'type' => 'expense',
            'amount_minor' => 200_000,
            'currency' => 'UZS',
            'occurred_on' => CarbonImmutable::now()->subDays($daysAgo)->toDateString(),
            'source' => 'dashboard',
        ]);
    }

    // Starting balance: 1m - 600k = 400k. Already below threshold → breach on day 0.
    $forecast = $this->service->project($this->company, 30, 500_000);

    expect($forecast->breach)->not->toBeNull();
    expect($forecast->breach->expectedMinor)->toBe(400_000);
});

test('no breach when projection stays above threshold', function (): void {
    Transaction::create([
        'company_id' => $this->company->id,
        'category_id' => $this->incomeCategory->id,
        'created_by_user_id' => $this->owner->id,
        'type' => 'income',
        'amount_minor' => 50_000_000,
        'currency' => 'UZS',
        'occurred_on' => CarbonImmutable::now()->subDays(10)->toDateString(),
        'source' => 'dashboard',
    ]);

    $forecast = $this->service->project($this->company, 30, 1_000_000);

    expect($forecast->breach)->toBeNull();
});
