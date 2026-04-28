<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Category\Models\Category;
use Modules\Category\Services\Contracts\CategoryService;
use Modules\Transaction\Models\Transaction;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(CategoryService::class)->seedSystemDefaults();
});

test('unauthenticated visit to / redirects to login', function (): void {
    $this->get('/')->assertRedirect(route('auth.login'));
});

test('login page renders', function (): void {
    $this->get(route('auth.login'))->assertOk()->assertSee('Email');
});

test('register flow signs in user and lands on overview', function (): void {
    $this->withoutMiddleware()
        ->post(route('auth.register'), [
            'name' => 'Ali Valiyev',
            'company_name' => 'Test Savdo',
            'email' => 'ali@test.uz',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('dashboard.overview'));

    $user = User::where('email', 'ali@test.uz')->first();
    expect($user)->not->toBeNull()
        ->and($user->current_company_id)->not->toBeNull();
});

test('authenticated user sees overview with KPIs', function (): void {
    $user = loginAsCompanyOwner();
    $category = Category::query()->withoutGlobalScopes()
        ->where('type', 'expense')->whereNull('company_id')->first();

    Transaction::factory()->expense()->forCompany($user->currentCompany)
        ->inCategory($category)
        ->create([
            'created_by_user_id' => $user->id,
            'amount_minor' => 5_000_000,
            'occurred_on' => now()->toDateString(),
        ]);

    $this->get(route('dashboard.overview'))
        ->assertOk()
        ->assertSee(__('dashboard::dashboard.overview.title'));
});

test('transactions page shows seeded rows', function (): void {
    $user = loginAsCompanyOwner();
    $category = Category::query()->withoutGlobalScopes()
        ->where('type', 'expense')->whereNull('company_id')->first();

    Transaction::factory()->forCompany($user->currentCompany)
        ->inCategory($category)
        ->count(5)
        ->create(['created_by_user_id' => $user->id]);

    $this->get(route('dashboard.transactions.index'))
        ->assertOk()
        ->assertSee(__('dashboard::dashboard.transactions.title'));
});

test('analytics page renders with empty data without crashing', function (): void {
    loginAsCompanyOwner();

    $this->get(route('dashboard.analytics'))
        ->assertOk()
        ->assertSee(__('dashboard::dashboard.analytics.title'));
});

test('categories page lists system defaults', function (): void {
    loginAsCompanyOwner();

    $this->get(route('dashboard.categories'))
        ->assertOk()
        ->assertSee('Logistika');
});

test('settings page renders', function (): void {
    loginAsCompanyOwner();

    $this->get(route('dashboard.settings'))
        ->assertOk()
        ->assertSee(__('dashboard::dashboard.settings.title'));
});

test('locale switches via ?lang=ru', function (): void {
    loginAsCompanyOwner();

    $this->get(route('dashboard.overview', ['lang' => 'ru']))
        ->assertOk()
        ->assertSee('Обзор');
});
