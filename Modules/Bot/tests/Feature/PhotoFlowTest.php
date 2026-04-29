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
use OpenAI\Responses\Chat\CreateResponse;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();
    app(CategoryService::class)->seedSystemDefaults();

    /** @var CompanyService $companies */
    $companies = app(CompanyService::class);
    $this->user = User::factory()->create(['phone' => '+998994288038', 'telegram_id' => '8800']);
    $this->company = $companies->createForOwner($this->user, 'Acme');
    $this->user->refresh();

    // 1×1 PNG fixture (tiny but valid magic bytes).
    $this->photoPath = tempnam(sys_get_temp_dir(), 'tg-photo-').'.jpg';
    file_put_contents($this->photoPath, hex2bin('FFD8FFE000104A464946000101010060006000') ?: 'jpg');

    $this->telegram = new FakeTelegramClient;
    $this->telegram->downloadPath = $this->photoPath;
    app()->instance(TelegramClient::class, $this->telegram);
});

afterEach(function (): void {
    if (isset($this->photoPath) && is_file($this->photoPath)) {
        @unlink($this->photoPath);
    }
});

test('photo → vision → confirm prompt', function (): void {
    $visionPayload = [
        'type' => 'expense',
        'amount_major' => 75_000,
        'currency' => 'UZS',
        'category_hint' => 'restaurant',
        'note' => 'Cafe',
        'occurred_on' => null,
        'confidence' => 0.88,
        'clarification' => null,
    ];

    $fake = OpenAI::fake([
        CreateResponse::fake([
            'choices' => [[
                'index' => 0,
                'finish_reason' => 'stop',
                'message' => [
                    'role' => 'assistant',
                    'content' => json_encode($visionPayload),
                ],
            ]],
            'usage' => ['prompt_tokens' => 800, 'completion_tokens' => 40, 'total_tokens' => 840],
        ]),
    ]);
    app()->instance(ClientContract::class, $fake);

    ProcessTelegramUpdate::dispatchSync([
        'message' => [
            'message_id' => 1,
            'chat' => ['id' => 8800],
            'from' => ['id' => 8800, 'language_code' => 'uz'],
            'photo' => [
                ['file_id' => 'small', 'file_size' => 1024],
                ['file_id' => 'large-receipt', 'file_size' => 16_384],
            ],
            'caption' => 'Cafe lunch',
        ],
    ]);

    expect($this->telegram->downloadedFileIds)->toBe(['large-receipt']);

    $msg = $this->telegram->lastSent();
    expect($msg['text'])->toContain("75\u{202F}000")
        ->and($msg['reply_markup']['inline_keyboard'][0][0]['callback_data'] ?? null)->toBe('tx:confirm');

    /** @var ConversationStore $store */
    $store = app(ConversationStore::class);
    expect($store->load(8800)->phase)->toBe(ConversationState::PHASE_PENDING_CONFIRM);
});
