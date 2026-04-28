<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Category\Models\Category;
use Modules\Category\Models\CategoryTranslation;
use Modules\Category\Services\Contracts\CategoryService;
use Modules\Company\Services\Contracts\CompanyService;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->categories = app(CategoryService::class);
    $this->companies = app(CompanyService::class);
});

test('seedSystemDefaults creates 11 expense + 5 income categories with 3 translations each', function (): void {
    $this->categories->seedSystemDefaults();

    $expense = Category::query()->withoutGlobalScopes()
        ->where('type', Category::TYPE_EXPENSE)
        ->whereNull('company_id')
        ->count();

    $income = Category::query()->withoutGlobalScopes()
        ->where('type', Category::TYPE_INCOME)
        ->whereNull('company_id')
        ->count();

    expect($expense)->toBe(11)
        ->and($income)->toBe(5);

    $translationCount = CategoryTranslation::query()->count();
    expect($translationCount)->toBe(($expense + $income) * 3);
});

test('seedSystemDefaults is idempotent', function (): void {
    $this->categories->seedSystemDefaults();
    $this->categories->seedSystemDefaults();

    $count = Category::query()->withoutGlobalScopes()->whereNull('company_id')->count();
    expect($count)->toBe(16);
});

test('forCompany returns system defaults plus company custom categories', function (): void {
    $this->categories->seedSystemDefaults();
    $owner = User::factory()->create();
    $company = $this->companies->createForOwner($owner, 'A');

    $custom = $this->categories->createCustom(
        $company,
        Category::TYPE_EXPENSE,
        'Test xarajat',
    );

    $rows = $this->categories->forCompany($company);

    expect($rows->contains(fn ($c) => $c->id === $custom->id))->toBeTrue();
    expect($rows->where('is_system', true)->count())->toBe(16);
});

test('archive flips is_archived and excludes from default listing', function (): void {
    $this->categories->seedSystemDefaults();
    $owner = User::factory()->create();
    $company = $this->companies->createForOwner($owner, 'A');

    $cat = $this->categories->createCustom($company, Category::TYPE_EXPENSE, 'X');
    $this->categories->archive($cat);

    $rows = $this->categories->forCompany($company);
    expect($rows->contains('id', $cat->id))->toBeFalse();
});
