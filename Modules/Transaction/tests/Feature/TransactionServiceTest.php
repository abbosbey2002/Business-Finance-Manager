<?php

declare(strict_types=1);

use App\Models\User;
use App\Support\Data\CreateTransactionData;
use App\Support\Data\UpdateTransactionData;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Category\Models\Category;
use Modules\Category\Services\Contracts\CategoryService;
use Modules\Company\Services\Contracts\CompanyService;
use Modules\Transaction\Models\Transaction;
use Modules\Transaction\Models\TransactionEdit;
use Modules\Transaction\Services\Contracts\TransactionService;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->transactions = app(TransactionService::class);
    $this->companies = app(CompanyService::class);

    /** @var CategoryService $categories */
    $categories = app(CategoryService::class);
    $categories->seedSystemDefaults();

    $this->owner = User::factory()->create();
    $this->company = $this->companies->createForOwner($this->owner, 'Tester');
    $this->category = Category::query()
        ->withoutGlobalScopes()
        ->where('type', Category::TYPE_EXPENSE)
        ->whereNull('company_id')
        ->first();
});

test('create stores transaction and writes audit row', function (): void {
    $data = new CreateTransactionData(
        type: Transaction::TYPE_EXPENSE,
        categoryId: $this->category->id,
        amount: Money::fromMinor(15_000_000), // 150 000 so'm
        occurredOn: CarbonImmutable::parse('2026-04-27'),
        note: 'Tashkent ofis ijarasi',
    );

    $tx = $this->transactions->create($this->company, $this->owner, $data);

    expect($tx->amount_minor)->toBe(15_000_000)
        ->and($tx->currency)->toBe('UZS')
        ->and($tx->company_id)->toBe($this->company->id)
        ->and($tx->created_by_user_id)->toBe($this->owner->id);

    $audit = TransactionEdit::query()->where('transaction_id', $tx->id)->first();
    expect($audit)->not->toBeNull()
        ->and($audit->action)->toBe('created');
});

test('paginateForCompany returns only same-company transactions', function (): void {
    $other = User::factory()->create();
    $otherCompany = $this->companies->createForOwner($other, 'Other');

    Transaction::factory()->forCompany($this->company)->inCategory($this->category)
        ->count(3)->create(['created_by_user_id' => $this->owner->id]);
    Transaction::factory()->forCompany($otherCompany)->inCategory($this->category)
        ->count(5)->create(['created_by_user_id' => $other->id]);

    $page = $this->transactions->paginateForCompany($this->company);

    expect($page->total())->toBe(3);
});

test('delete soft-deletes and writes audit row', function (): void {
    $tx = Transaction::factory()
        ->forCompany($this->company)
        ->inCategory($this->category)
        ->create(['created_by_user_id' => $this->owner->id]);

    $this->transactions->delete($tx, $this->owner, 'duplicate');

    expect($tx->fresh()->trashed())->toBeTrue();
    $audit = TransactionEdit::query()->where('transaction_id', $tx->id)
        ->where('action', 'deleted')->first();
    expect($audit)->not->toBeNull()
        ->and($audit->reason)->toBe('duplicate');
});

test('update writes diff in audit row', function (): void {
    $tx = Transaction::factory()
        ->forCompany($this->company)
        ->inCategory($this->category)
        ->create([
            'created_by_user_id' => $this->owner->id,
            'amount_minor' => 1_000_000,
        ]);

    $this->transactions->update(
        $tx,
        $this->owner,
        new UpdateTransactionData(amount: Money::fromMinor(2_000_000), reason: 'corrected'),
    );

    expect($tx->fresh()->amount_minor)->toBe(2_000_000);

    $audit = TransactionEdit::query()->where('transaction_id', $tx->id)
        ->where('action', 'updated')->first();
    expect($audit)->not->toBeNull()
        ->and($audit->reason)->toBe('corrected');
});
