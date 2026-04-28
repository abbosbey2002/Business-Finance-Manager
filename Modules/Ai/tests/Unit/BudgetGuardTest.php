<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Modules\Ai\Exceptions\BudgetExceeded;
use Modules\Ai\Support\BudgetGuard;
use Modules\Company\Models\Company;
use Modules\Company\Services\Contracts\CompanyService;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var CompanyService $companies */
    $companies = app(CompanyService::class);
    $owner = User::factory()->create();
    $this->company = $companies->createForOwner($owner, 'Acme');

    $this->guard = new BudgetGuard(
        cache: Cache::store('array'),
        pricing: [
            'chat_prompt_per_1k' => 0.015,
            'chat_completion_per_1k' => 0.06,
            'whisper_per_minute' => 0.6,
        ],
        dailyCapCents: 200,
    );
});

test('starts at zero and allows requests', function (): void {
    expect($this->guard->spentToday($this->company))->toBe(0);
    $this->guard->assertHasBudget($this->company);
    expect(true)->toBeTrue();
});

test('records chat usage rounded up', function (): void {
    // 1000 prompt + 1000 completion = 0.015 + 0.06 = 0.075¢ → ceil(1)
    $spent = $this->guard->recordChatUsage($this->company, 1000, 1000);

    expect($spent)->toBe(1);
});

test('records whisper usage rounded up', function (): void {
    // 1 minute = 0.6¢ → ceil(1)
    $spent = $this->guard->recordWhisperUsage($this->company, 1.0);

    expect($spent)->toBe(1);
});

test('blocks once daily cap reached', function (): void {
    // Push the company over the 200¢ cap with one fat call.
    // chat_prompt_per_1k=0.015, chat_completion_per_1k=0.06
    // Use 100k prompt + 100k completion → 1.5 + 6 = 7.5¢ per call. Loop until cap.
    for ($i = 0; $i < 30; $i++) {
        $this->guard->recordChatUsage($this->company, 100_000, 100_000);
    }

    expect($this->guard->spentToday($this->company))->toBeGreaterThanOrEqual(200);

    $this->guard->assertHasBudget($this->company);
})->throws(BudgetExceeded::class);

test('isolates spend per company', function (): void {
    $other = Company::factory()->create();

    $this->guard->recordChatUsage($this->company, 1_000_000, 1_000_000);

    expect($this->guard->spentToday($other))->toBe(0);
});
