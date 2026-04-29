<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Modules\Bot\DTOs\ConversationState;
use Modules\Bot\Jobs\ProcessTelegramUpdate;
use Modules\Bot\Services\Contracts\ConversationStore;
use Modules\Bot\Services\Contracts\TelegramClient;
use Modules\Bot\Tests\FakeTelegramClient;
use Modules\Category\Services\Contracts\CategoryService;
use Modules\Company\Services\Contracts\CompanyService;
use OpenAI\Contracts\ClientContract;
use OpenAI\Laravel\Facades\OpenAI;
use OpenAI\Responses\Audio\TranscriptionResponse;
use OpenAI\Responses\Chat\CreateResponse;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();
    app(CategoryService::class)->seedSystemDefaults();

    /** @var CompanyService $companies */
    $companies = app(CompanyService::class);
    $this->user = User::factory()->create(['phone' => '+998994288038', 'telegram_id' => '7700']);
    $this->company = $companies->createForOwner($this->user, 'Acme');
    $this->user->refresh();

    // Stage a small audio fixture on disk so Whisper can size-check it.
    $this->audioPath = tempnam(sys_get_temp_dir(), 'tg-voice-').'.ogg';
    file_put_contents($this->audioPath, str_repeat('a', 4096));

    $this->telegram = new FakeTelegramClient;
    $this->telegram->downloadPath = $this->audioPath;
    app()->instance(TelegramClient::class, $this->telegram);
});

afterEach(function (): void {
    if (isset($this->audioPath) && is_file($this->audioPath)) {
        @unlink($this->audioPath);
    }
});

test('voice → whisper → confirm prompt', function (): void {
    $fake = OpenAI::fake([
        TranscriptionResponse::fake([
            'text' => "ijara to'ladim 5 mln so'm",
            'language' => 'uz',
            'duration' => 6.0,
        ]),
        CreateResponse::fake([
            'choices' => [[
                'index' => 0,
                'finish_reason' => 'stop',
                'message' => [
                    'role' => 'assistant',
                    'content' => json_encode([
                        'kind' => 'transaction_create',
                        'confidence' => 0.92,
                        'transaction' => [
                            'type' => 'expense',
                            'amount_major' => 5_000_000,
                            'currency' => 'UZS',
                            'category_hint' => 'rent',
                            'note' => 'ijara',
                            'occurred_on' => null,
                        ],
                        'clarification' => null,
                    ]),
                ],
            ]],
            'usage' => ['prompt_tokens' => 90, 'completion_tokens' => 30, 'total_tokens' => 120],
        ]),
    ]);
    app()->instance(ClientContract::class, $fake);

    ProcessTelegramUpdate::dispatchSync([
        'message' => [
            'message_id' => 1,
            'chat' => ['id' => 7700],
            'from' => ['id' => 7700, 'language_code' => 'uz'],
            'voice' => ['file_id' => 'voice-abc', 'duration' => 6],
        ],
    ]);

    expect($this->telegram->downloadedFileIds)->toBe(['voice-abc']);

    $confirmMsg = $this->telegram->lastSent();
    expect($confirmMsg['text'])->toContain("5\u{202F}000\u{202F}000")
        ->and($confirmMsg['reply_markup']['inline_keyboard'][0][0]['callback_data'] ?? null)->toBe('tx:confirm');

    /** @var ConversationStore $store */
    $store = app(ConversationStore::class);
    expect($store->load(7700)->phase)->toBe(ConversationState::PHASE_PENDING_CONFIRM);

    // The audio fixture must be cleaned up after consumption.
    expect(is_file($this->audioPath))->toBeFalse();
});
