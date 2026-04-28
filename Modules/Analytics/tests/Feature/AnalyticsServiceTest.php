<?php

declare(strict_types=1);

use App\Models\User;
use App\Support\Data\DatePeriod;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Analytics\Services\Contracts\AnalyticsService;
use Modules\Category\Models\Category;
use Modules\Category\Services\Contracts\CategoryService;
use Modules\Company\Services\Contracts\CompanyService;
use Modules\Transaction\Models\Transaction;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->analytics = app(AnalyticsService::class);
    $this->companies = app(CompanyService::class);
    app(CategoryService::class)->seedSystemDefaults();

    $this->owner = User::factory()->create();
    $this->company = $this->companies->createForOwner($this->owner, 'A');
    $this->category = Category::query()->withoutGlobalScopes()
        ->where('type', Category::TYPE_EXPENSE)->whereNull('company_id')->first();
});

test('totalsForPeriod sums same-company expenses only', function (): void {
    $other = User::factory()->create();
    $otherCo = $this->companies->createForOwner($other, 'B');

    Transaction::factory()->expense()->forCompany($this->company)
        ->inCategory($this->category)
        ->create([
            'created_by_user_id' => $this->owner->id,
            'amount_minor' => 100_000,
            'occurred_on' => CarbonImmutable::now()->toDateString(),
        ]);
    Transaction::factory()->expense()->forCompany($this->company)
        ->inCategory($this->category)
        ->create([
            'created_by_user_id' => $this->owner->id,
            'amount_minor' => 250_000,
            'occurred_on' => CarbonImmutable::now()->toDateString(),
        ]);
    Transaction::factory()->expense()->forCompany($otherCo)
        ->inCategory($this->category)
        ->create([
            'created_by_user_id' => $other->id,
            'amount_minor' => 999_000,
            'occurred_on' => CarbonImmutable::now()->toDateString(),
        ]);

    $sum = $this->analytics->totalsForPeriod(
        $this->company,
        Transaction::TYPE_EXPENSE,
        DatePeriod::today(),
    );

    expect($sum->minor)->toBe(350_000);
});

test('breakdownByCategory groups by category', function (): void {
    $expenseCats = Category::query()->withoutGlobalScopes()
        ->where('type', Category::TYPE_EXPENSE)
        ->whereNull('company_id')
        ->limit(2)->get();

    foreach ($expenseCats as $cat) {
        Transaction::factory()->expense()->forCompany($this->company)
            ->inCategory($cat)->count(2)
            ->create([
                'created_by_user_id' => $this->owner->id,
                'amount_minor' => 100_000,
                'occurred_on' => CarbonImmutable::now()->toDateString(),
            ]);
    }

    $rows = $this->analytics->breakdownByCategory(
        $this->company,
        DatePeriod::today(),
        Transaction::TYPE_EXPENSE,
    );

    expect($rows)->toHaveCount(2);
    expect($rows->sum('total_minor'))->toBe(400_000);
    expect($rows->sum('transaction_count'))->toBe(4);
});

test('comparePeriodOverPeriod returns delta', function (): void {
    Transaction::factory()->expense()->forCompany($this->company)
        ->inCategory($this->category)->create([
            'created_by_user_id' => $this->owner->id,
            'amount_minor' => 200_000,
            'occurred_on' => CarbonImmutable::now()->toDateString(),
        ]);
    Transaction::factory()->expense()->forCompany($this->company)
        ->inCategory($this->category)->create([
            'created_by_user_id' => $this->owner->id,
            'amount_minor' => 100_000,
            'occurred_on' => CarbonImmutable::now()->subDay()->toDateString(),
        ]);

    $result = $this->analytics->comparePeriodOverPeriod(
        $this->company,
        Transaction::TYPE_EXPENSE,
        DatePeriod::today(),
        DatePeriod::today()->previous(),
    );

    expect($result['current']->minor)->toBe(200_000)
        ->and($result['previous']->minor)->toBe(100_000)
        ->and($result['delta_minor'])->toBe(100_000)
        ->and($result['delta_pct'])->toBe(100.0);
});
