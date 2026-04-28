<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Modules\Ai\Exceptions\TranscriptionFailed;
use Modules\Ai\Services\Contracts\TranscriptionService;
use Modules\Ai\Support\BudgetGuard;
use Modules\Company\Services\Contracts\CompanyService;
use OpenAI\Contracts\ClientContract;
use OpenAI\Laravel\Facades\OpenAI;
use OpenAI\Responses\Audio\TranscriptionResponse;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();

    /** @var CompanyService $companies */
    $companies = app(CompanyService::class);
    $owner = User::factory()->create();
    $this->company = $companies->createForOwner($owner, 'Acme');

    $this->fakeOpenAi = OpenAI::fake([
        TranscriptionResponse::fake([
            'text' => 'ijara to\'ladim 5 million so\'m',
            'language' => 'uz',
            'duration' => 6.4,
        ]),
    ]);
    app()->instance(ClientContract::class, $this->fakeOpenAi);

    // Realistic Telegram voice OGG ~ a few KB.
    $this->audioPath = tempnam(sys_get_temp_dir(), 'whisper-test-').'.ogg';
    file_put_contents($this->audioPath, str_repeat('a', 4096));
});

afterEach(function (): void {
    if (isset($this->audioPath) && is_file($this->audioPath)) {
        @unlink($this->audioPath);
    }
});

test('transcribes a file and returns text + language + duration', function (): void {
    /** @var TranscriptionService $whisper */
    $whisper = app(TranscriptionService::class);

    $result = $whisper->transcribe($this->company, $this->audioPath, 'uz');

    expect($result->text)->toBe("ijara to'ladim 5 million so'm")
        ->and($result->language)->toBe('uz')
        ->and($result->durationSeconds)->toBe(6.4);
});

test('refuses missing files without calling OpenAI', function (): void {
    /** @var TranscriptionService $whisper */
    $whisper = app(TranscriptionService::class);

    $whisper->transcribe($this->company, '/tmp/does-not-exist.ogg');
})->throws(TranscriptionFailed::class);

test('refuses oversized files', function (): void {
    config()->set('ai.whisper_max_bytes', 1024);

    // Re-bind the WhisperClient to pick up the smaller limit.
    app()->forgetInstance(TranscriptionService::class);

    /** @var TranscriptionService $whisper */
    $whisper = app(TranscriptionService::class);

    $whisper->transcribe($this->company, $this->audioPath);
})->throws(TranscriptionFailed::class, 'Audio file is 4096 bytes; max allowed is 1024.');

test('charges the budget for the audio duration', function (): void {
    /** @var TranscriptionService $whisper */
    $whisper = app(TranscriptionService::class);
    /** @var BudgetGuard $guard */
    $guard = app(BudgetGuard::class);

    expect($guard->spentToday($this->company))->toBe(0);

    $whisper->transcribe($this->company, $this->audioPath, 'uz');

    // 6.4s ≈ 0.107 min × 0.6¢/min = 0.064¢ → ceil(1).
    expect($guard->spentToday($this->company))->toBe(1);
});
