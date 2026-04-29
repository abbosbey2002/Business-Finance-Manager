<?php

declare(strict_types=1);

use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
*/
pest()
    ->extend(TestCase::class)
    ->beforeEach(function (): void {
        // External services are never reached in tests. Strict global preventStrayRequests
        // catches any forgotten Http::fake.
        Http::preventStrayRequests();

        // Telegram + OpenAI fakes are wired here once their respective packages
        // expose a fake() facade method we can call without a constructor arg.
        // The packages we use today (irazasyed/telegram-bot-sdk, openai-php/laravel)
        // are exercised only inside Bot/Ai modules — see Phase 5.
    })
    ->in('Feature', 'Unit');

pest()
    ->extend(TestCase::class)
    ->beforeEach(function (): void {
        Http::preventStrayRequests();
    })
    ->in(
        __DIR__.'/../Modules/Auth/tests/Feature',
        __DIR__.'/../Modules/Auth/tests/Unit',
        __DIR__.'/../Modules/Company/tests/Feature',
        __DIR__.'/../Modules/Company/tests/Unit',
        __DIR__.'/../Modules/Category/tests/Feature',
        __DIR__.'/../Modules/Category/tests/Unit',
        __DIR__.'/../Modules/Transaction/tests/Feature',
        __DIR__.'/../Modules/Transaction/tests/Unit',
        __DIR__.'/../Modules/Analytics/tests/Feature',
        __DIR__.'/../Modules/Analytics/tests/Unit',
        __DIR__.'/../Modules/Ai/tests/Feature',
        __DIR__.'/../Modules/Ai/tests/Unit',
        __DIR__.'/../Modules/Bot/tests/Feature',
        __DIR__.'/../Modules/Bot/tests/Unit',
        __DIR__.'/../Modules/Forecast/tests/Feature',
        __DIR__.'/../Modules/Forecast/tests/Unit',
    );

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
*/
expect()->extend('toBeMoneyMinor', function (int $expected) {
    return $this->toBeInstanceOf(Money::class)
        ->and($this->value->minor)->toBe($expected);
});

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/
function loginAsCompanyOwner(?string $companyName = null): User
{
    /** @var User $user */
    $user = User::factory()->withCompany($companyName)->create();
    test()->actingAs($user->refresh());

    return $user;
}
