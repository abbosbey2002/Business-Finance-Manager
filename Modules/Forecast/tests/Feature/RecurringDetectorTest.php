<?php

declare(strict_types=1);

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Category\Models\Category;
use Modules\Category\Services\Contracts\CategoryService;
use Modules\Company\Services\Contracts\CompanyService;
use Modules\Forecast\Services\Contracts\RecurringDetector;
use Modules\Transaction\Models\Transaction;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(CategoryService::class)->seedSystemDefaults();

    $this->owner = User::factory()->create();
    $this->company = app(CompanyService::class)->createForOwner($this->owner, 'Acme');
    $this->detector = app(RecurringDetector::class);

    $this->expenseCategories = Category::query()->withoutGlobalScopes()
        ->where('type', 'expense')
        ->whereNull('company_id')
        ->limit(3)
        ->get();
    $this->incomeCategory = Category::query()->withoutGlobalScopes()
        ->where('type', 'income')
        ->whereNull('company_id')
        ->first();
});

function tx(int $companyId, int $userId, int $categoryId, string $type, int $amountMinor, string $occurredOn): void
{
    Transaction::create([
        'company_id' => $companyId,
        'category_id' => $categoryId,
        'created_by_user_id' => $userId,
        'type' => $type,
        'amount_minor' => $amountMinor,
        'currency' => 'UZS',
        'occurred_on' => $occurredOn,
        'note' => null,
        'source' => 'dashboard',
    ]);
}

test('detects a stable monthly expense', function (): void {
    $rentCat = $this->expenseCategories[0];
    foreach ([90, 60, 30, 0] as $daysAgo) {
        tx(
            $this->company->id,
            $this->owner->id,
            $rentCat->id,
            'expense',
            5_000_000,
            CarbonImmutable::now()->subDays($daysAgo)->toDateString(),
        );
    }

    $found = $this->detector->detect($this->company, 90);

    expect($found)->toHaveCount(1);
    $rec = $found[0];
    expect($rec->categoryId)->toBe($rentCat->id)
        ->and($rec->type)->toBe('expense')
        ->and($rec->amountMinor)->toBe(5_000_000)
        ->and($rec->periodDays)->toBe(30)
        ->and($rec->observations)->toBe(4)
        ->and($rec->confidence)->toBeGreaterThan(0.8);
});

test('skips a single-occurrence transaction', function (): void {
    tx(
        $this->company->id,
        $this->owner->id,
        $this->expenseCategories[0]->id,
        'expense',
        300_000,
        CarbonImmutable::now()->subDays(20)->toDateString(),
    );

    $found = $this->detector->detect($this->company, 90);

    expect($found)->toBeEmpty();
});

test('skips highly irregular noise', function (): void {
    $cat = $this->expenseCategories[1];
    foreach ([90, 75, 12, 1] as $daysAgo) {
        // gaps: 15, 63, 11 — wildly different, low stability.
        tx($this->company->id, $this->owner->id, $cat->id, 'expense', 100_000, CarbonImmutable::now()->subDays($daysAgo)->toDateString());
    }

    $found = $this->detector->detect($this->company, 90);

    expect($found)->toBeEmpty();
});

test('detects a weekly income stream', function (): void {
    foreach ([28, 21, 14, 7, 0] as $daysAgo) {
        tx(
            $this->company->id,
            $this->owner->id,
            $this->incomeCategory->id,
            'income',
            1_000_000,
            CarbonImmutable::now()->subDays($daysAgo)->toDateString(),
        );
    }

    $found = $this->detector->detect($this->company, 90);

    expect($found)->toHaveCount(1)
        ->and($found[0]->periodDays)->toBe(7)
        ->and($found[0]->type)->toBe('income');
});

test('uses median amount, not mean — robust to one outlier', function (): void {
    $cat = $this->expenseCategories[2];
    // Four monthly txs at 500k, one at 5M (outlier — late fee).
    foreach ([
        [120, 500_000],   // outside lookback, ignored
        [90, 500_000],
        [60, 5_000_000],  // outlier
        [30, 500_000],
        [0, 500_000],
    ] as [$daysAgo, $amount]) {
        tx($this->company->id, $this->owner->id, $cat->id, 'expense', $amount, CarbonImmutable::now()->subDays($daysAgo)->toDateString());
    }

    $found = $this->detector->detect($this->company, 90);

    expect($found)->toHaveCount(1);
    expect($found[0]->amountMinor)->toBe(500_000); // median, not mean
});
