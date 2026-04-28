<?php

declare(strict_types=1);

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Ai\Tools\BreakdownTool;
use Modules\Ai\Tools\ComparePeriodsTool;
use Modules\Ai\Tools\GetTotalTool;
use Modules\Ai\Tools\ListTransactionsTool;
use Modules\Analytics\Services\Contracts\AnalyticsService;
use Modules\Category\Models\Category;
use Modules\Category\Services\Contracts\CategoryService;
use Modules\Company\Services\Contracts\CompanyService;
use Modules\Transaction\Models\Transaction;
use Modules\Transaction\Services\Contracts\TransactionService;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var CompanyService $companies */
    $companies = app(CompanyService::class);
    app(CategoryService::class)->seedSystemDefaults();

    $this->owner = User::factory()->create();
    $this->company = $companies->createForOwner($this->owner, 'Acme');
    $this->category = Category::query()->withoutGlobalScopes()
        ->where('type', Category::TYPE_EXPENSE)->whereNull('company_id')->first();
});

test('GetTotalTool returns formatted total for the period', function (): void {
    Transaction::factory()->expense()->forCompany($this->company)
        ->inCategory($this->category)
        ->create([
            'created_by_user_id' => $this->owner->id,
            'amount_minor' => 750_000,
            'occurred_on' => CarbonImmutable::now()->toDateString(),
        ]);

    $tool = new GetTotalTool(app(AnalyticsService::class));
    $result = $tool->execute($this->company, ['type' => 'expense', 'period' => 'this_month']);

    expect($result['type'])->toBe('expense')
        ->and($result['total_minor'])->toBe(750_000)
        ->and($result['currency'])->toBe($this->company->default_currency)
        ->and($result['period']['from'])->not->toBeEmpty()
        ->and($result['period']['to'])->not->toBeEmpty();
});

test('GetTotalTool exposes a JSON schema with the right enum', function (): void {
    $schema = (new GetTotalTool(app(AnalyticsService::class)))->parametersSchema();

    expect($schema['properties']['type']['enum'])->toBe(['income', 'expense'])
        ->and($schema['required'])->toContain('type', 'period')
        ->and($schema['additionalProperties'])->toBeFalse();
});

test('BreakdownTool returns rows ordered by total descending', function (): void {
    $expenseCats = Category::query()->withoutGlobalScopes()
        ->where('type', Category::TYPE_EXPENSE)
        ->whereNull('company_id')->limit(2)->get();

    Transaction::factory()->expense()->forCompany($this->company)
        ->inCategory($expenseCats[0])->create([
            'created_by_user_id' => $this->owner->id,
            'amount_minor' => 100_000,
            'occurred_on' => CarbonImmutable::now()->toDateString(),
        ]);
    Transaction::factory()->expense()->forCompany($this->company)
        ->inCategory($expenseCats[1])->count(3)->create([
            'created_by_user_id' => $this->owner->id,
            'amount_minor' => 200_000,
            'occurred_on' => CarbonImmutable::now()->toDateString(),
        ]);

    $tool = new BreakdownTool(app(AnalyticsService::class));
    $result = $tool->execute($this->company, ['type' => 'expense', 'period' => 'this_month']);

    expect($result['rows'][0]['total_minor'])->toBe(600_000)
        ->and($result['rows'][1]['total_minor'])->toBe(100_000)
        ->and($result['rows'][0]['transaction_count'])->toBe(3);
});

test('BreakdownTool respects limit', function (): void {
    $tool = new BreakdownTool(app(AnalyticsService::class));
    $result = $tool->execute($this->company, ['period' => 'this_month', 'limit' => 5]);

    expect(count($result['rows']))->toBeLessThanOrEqual(5);
});

test('ComparePeriodsTool emits a delta', function (): void {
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

    $tool = new ComparePeriodsTool(app(AnalyticsService::class));
    $result = $tool->execute($this->company, ['type' => 'expense', 'period' => 'today']);

    expect($result['current']['total_minor'])->toBe(200_000)
        ->and($result['previous']['total_minor'])->toBe(100_000)
        ->and($result['delta_minor'])->toBe(100_000)
        ->and($result['delta_pct'])->toBe(100.0);
});

test('ListTransactionsTool returns trimmed rows', function (): void {
    Transaction::factory()->expense()->forCompany($this->company)
        ->inCategory($this->category)->count(3)
        ->create([
            'created_by_user_id' => $this->owner->id,
            'amount_minor' => 50_000,
            'occurred_on' => CarbonImmutable::now()->toDateString(),
        ]);

    $tool = new ListTransactionsTool(app(TransactionService::class));
    $result = $tool->execute($this->company, ['type' => 'expense', 'period' => 'this_month', 'limit' => 5]);

    expect($result['count'])->toBe(3)
        ->and($result['items'][0])->toHaveKeys(['id', 'type', 'amount_minor', 'currency', 'occurred_on']);
});

test('ListTransactionsTool isolates data by company', function (): void {
    /** @var CompanyService $companies */
    $companies = app(CompanyService::class);
    $other = $companies->createForOwner(User::factory()->create(), 'Other');

    Transaction::factory()->expense()->forCompany($other)
        ->inCategory($this->category)
        ->create([
            'created_by_user_id' => $this->owner->id,
            'amount_minor' => 999_999,
            'occurred_on' => CarbonImmutable::now()->toDateString(),
        ]);

    $tool = new ListTransactionsTool(app(TransactionService::class));
    $result = $tool->execute($this->company, ['type' => 'expense', 'period' => 'this_month']);

    expect($result['count'])->toBe(0);
});
