---
name: pest-test
description: Write Pest 3 tests following this project's conventions — RefreshDatabase, factories, no real OpenAI/Telegram calls, multi-tenant isolation assertions, money in minor units. Trigger when adding tests for any Service, Handler, Tool, Job, Blade controller, or HTTP route.
---

# Write Pest tests for this project

Pest 3 is the test framework. Tests are organized by module under `Modules/{X}/Tests/{Feature,Unit}/`. Higher-level integration tests live in the root `tests/` only when they span modules.

## What to test (priority order)

1. **Critical paths first** — auth, transactions CRUD, bot webhook, AI tool execution, money math.
2. **Tenancy isolation** — every multi-tenant query must have a test asserting Company A cannot see Company B's data.
3. **Edge cases** — ambiguous bot input, missing slots, low-confidence intents, idempotent retries, FX conversion when currency != UZS.
4. **Empty states** — every page must have a test for the no-data view.
5. **Authorization** — every Policy method gets a test (allow + deny).

## Setup conventions

### Test database

The `app` container's test database is auto-managed. `Tests\TestCase` includes:

```php
abstract class TestCase extends Illuminate\Foundation\Testing\TestCase
{
    use RefreshDatabase;
    // ...
}
```

`RefreshDatabase` runs migrations once per process and wraps each test in a transaction — fast.

### Faking external services — non-negotiable

In `Pest.php`:

```php
uses(Tests\TestCase::class)->in('Feature', 'Unit');

beforeEach(function () {
    \OpenAI::fake();              // never hit OpenAI in tests
    \Telegram::fake();             // never hit Telegram
    \Http::preventStrayRequests(); // any other unintercepted HTTP call → test failure
});
```

If a test fails with "Stray HTTP request to api.openai.com" → you forgot to mock something.

## Helper functions (define once in `tests/Pest.php`)

```php
function loginAsCompanyOwner(?Company $company = null): User
{
    $company ??= Company::factory()->create();
    $user = User::factory()->create();
    $company->members()->attach($user, ['role' => 'owner']);
    $user->setCurrentCompany($company);
    actingAs($user);
    return $user;
}

function fakeIntent(string $intent, float $confidence = 0.95, array $slots = []): void
{
    app()->instance(IntentClassifier::class, new FakeIntentClassifier(
        new IntentResult($intent, $confidence, $slots)
    ));
}

function postWebhook(array $update): TestResponse
{
    return test()->postJson(
        route('telegram.webhook'),
        $update,
        ['X-Telegram-Bot-Api-Secret-Token' => config('services.telegram.webhook_secret')],
    );
}
```

## Test patterns

### Service test (Unit)

```php
use Modules\Transaction\Services\TransactionService;

it('creates a transaction with correct money in minor units', function () {
    $user = loginAsCompanyOwner();

    $tx = app(TransactionService::class)->log(
        company: $user->currentCompany,
        actor: $user,
        type: 'expense',
        amountMinor: 50_000_00,           // 50,000 UZS
        currency: 'UZS',
        categoryId: Category::factory()->expense()->for($user->currentCompany)->create()->id,
        occurredOn: '2026-04-27',
        note: 'Yangi printer',
    );

    expect($tx->amount_minor)->toBe(50_000_00)
        ->and($tx->currency)->toBe('UZS')
        ->and($tx->company_id)->toBe($user->currentCompany->id);
});

it('rejects negative amounts', function () {
    $user = loginAsCompanyOwner();
    expect(fn () => app(TransactionService::class)->log(
        company: $user->currentCompany,
        actor: $user,
        type: 'expense',
        amountMinor: -100_00,
        currency: 'UZS',
        categoryId: Category::factory()->expense()->for($user->currentCompany)->create()->id,
        occurredOn: '2026-04-27',
    ))->toThrow(\InvalidArgumentException::class);
});
```

### Tenancy isolation test (the most important class of test)

```php
it('does not leak transactions across companies', function () {
    $alice = loginAsCompanyOwner();
    $bobsCompany = Company::factory()->create();
    Transaction::factory()->expense()->for($bobsCompany)->create(['amount_minor' => 999_00]);

    $rows = app(TransactionService::class)->listForCompany(
        company: $alice->currentCompany,
        filters: [],
    );

    expect($rows)->toBeEmpty();
});
```

**Every** service method that takes a `Company` argument needs a test like this. The `CompanyScope` global scope is good but not infallible — verify.

### Bot webhook (Feature)

```php
it('processes a clean expense voice message', function () {
    $user = loginAsCompanyOwner();
    $user->update(['telegram_chat_id' => 123]);

    fakeIntent('log_expense', confidence: 0.92, slots: [
        'amount_minor' => 50_000_00,
        'category' => 'Logistika',
    ]);
    fakeWhisperReturns('50 ming logistikaga');

    postWebhook(voiceUpdate(chatId: 123, fileId: 'voice-001'))->assertOk();

    Bus::assertDispatched(ProcessTelegramMessage::class);
    Bus::dispatched(ProcessTelegramMessage::class)->each->handle();   // run inline

    expect(Transaction::count())->toBe(1);
    Telegram::assertSent(stringContaining: "50 000");
});

it('asks a follow-up when category is missing', function () {
    $user = loginAsCompanyOwner();
    $user->update(['telegram_chat_id' => 123]);

    fakeIntent('log_expense', confidence: 0.91, slots: ['amount_minor' => 50_000_00]);

    postWebhook(textUpdate(chatId: 123, text: '50000 oldim'));
    Bus::dispatched(ProcessTelegramMessage::class)->each->handle();

    expect(Transaction::count())->toBe(0);
    Telegram::assertSent(stringContaining: 'kategoriya');
});

it('is idempotent on update_id', function () {
    $user = loginAsCompanyOwner();
    $user->update(['telegram_chat_id' => 123]);
    fakeIntent('log_expense', confidence: 0.95, slots: ['amount_minor' => 1_000_00, 'category' => 'Boshqa']);

    postWebhook(textUpdate(updateId: 9001, chatId: 123, text: '1000 boshqa'));
    postWebhook(textUpdate(updateId: 9001, chatId: 123, text: '1000 boshqa'));   // duplicate

    Bus::dispatched(ProcessTelegramMessage::class)->each->handle();
    expect(Transaction::count())->toBe(1);
});
```

### AI tool test

See the `ai-tool` skill — the breakdown tool example covers the canonical pattern.

### Dashboard page (Blade controller) test

See the `dashboard-page` skill — the transactions page test block covers the canonical pattern. Key principles:

```php
test('overview page shows totals for the current period', function () {
    $user = loginAsCompanyOwner();
    Transaction::factory()->income()->for($user->currentCompany)->create(['amount_minor' => 1_000_000_00]);
    Transaction::factory()->expense()->for($user->currentCompany)->create(['amount_minor' => 300_000_00]);

    $this->get(route('dashboard.overview'))
        ->assertOk()
        ->assertViewHas('totals', fn ($t) => $t['income_minor'] === 1_000_000_00 && $t['expense_minor'] === 300_000_00);
});

test('overview shows onboarding empty state for brand-new company', function () {
    loginAsCompanyOwner();
    $this->get(route('dashboard.overview'))
        ->assertOk()
        ->assertSee(__('dashboard.overview.empty.title'));
});

test('unauthenticated user is redirected to signin', function () {
    $this->get(route('dashboard.overview'))
        ->assertRedirect(route('login'));
});
```

Blade page tests assert on (a) HTTP status, (b) view name, (c) view data shape, (d) key user-visible copy. Do NOT assert on full HTML — too brittle.

### Job retry test

```php
it('retries Whisper when OpenAI returns 503', function () {
    \OpenAI::fake([
        // first call fails, second succeeds
        new \OpenAI\Exceptions\TransporterException(/* ... */),
        TranscriptionResponseFake::make('50 ming'),
    ]);

    expect(fn () => (new ProcessTelegramMessage(/* ... */))->handle())->not->toThrow(Exception::class);
});
```

### Datasets — for input parsing

The `Money::parse()` parser is critical (handles "50k", "50 ming", "50 000", etc.). Cover with a dataset:

```php
it('parses Uzbek number shorthands', function (string $input, int $expectedMinor) {
    expect(Money::parse($input, 'UZS')->minor())->toBe($expectedMinor);
})->with([
    ['50k', 50_000_00],
    ['50 ming', 50_000_00],
    ['50.000', 50_000_00],          // dot as thousand separator
    ['50,000', 50_000_00],          // comma as thousand separator
    ['50 000', 50_000_00],
    ['1 mln', 1_000_000_00],
    ['1.5 mln', 1_500_000_00],
    ['1,5 mln', 1_500_000_00],      // Russian decimal comma
    ['1500000', 1_500_000_00],
]);
```

## Money assertions — never assert formatted strings

❌ `expect($result)->toBe('50 000 so\'m')` — locale and spacing brittle
✅ `expect($tx->amount_minor)->toBe(50_000_00)` — exact integer

If you need to assert the user-visible string, use `stringContaining` and check the digits only:

```php
Telegram::assertSent(stringContaining: '50 000');
```

## Speed

Pest is fast but the suite must stay fast. Rules:

- **No `sleep()`**. Ever. Use `travel(...)` from `Illuminate\Support\Facades\Date`.
- **No real network**. Covered by `Http::preventStrayRequests()` above.
- **Factories are cheap; full seeds are not.** Don't call `php artisan db:seed` from tests — build only what the test needs.
- **Avoid `RefreshDatabase` if you can use `LazilyRefreshDatabase`** for read-only tests.

Target: full suite runs in <60s. If a test is >500ms, look at it.

## Quality gate

Before declaring tests done:

```bash
make test                                    # all green
make stan                                    # types still happy?
docker compose exec app ./vendor/bin/pest --coverage --min=70   # coverage threshold
```

If a critical-path file has <90% coverage, add tests until it does.

## Don't do this

- ❌ `Http::fake()` without `preventStrayRequests` — silent passes when you forgot to mock something.
- ❌ Asserting on `Telegram::assertSent` with the full localized string — locale-flaky.
- ❌ Tests that depend on test order (set/leak global state).
- ❌ Sharing factories across modules by importing — each module re-declares its own factory in `Database/Factories/`.
- ❌ `expect($x)->toBeTrue()` for booleans — say what's true: `expect($tx->isExpense())->toBeTrue()`.
- ❌ Hitting real OpenAI from a "smoke test." There is no smoke test that's worth the cost and flakiness.
