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
    $this->user = User::factory()->create(['phone' => '+998994288038', 'telegram_id' => '5500']);
    $this->company = $companies->createForOwner($this->user, 'Acme');
    $this->user->refresh();

    $this->telegram = new FakeTelegramClient;
    app()->instance(TelegramClient::class, $this->telegram);
});

function intentJson(array $payload): CreateResponse
{
    return CreateResponse::fake([
        'choices' => [[
            'index' => 0,
            'finish_reason' => 'stop',
            'message' => [
                'role' => 'assistant',
                'content' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            ],
        ]],
        'usage' => ['prompt_tokens' => 80, 'completion_tokens' => 30, 'total_tokens' => 110],
    ]);
}

test('text expense produces a pending confirm prompt', function (): void {
    $fake = OpenAI::fake([intentJson([
        'kind' => 'transaction_create',
        'confidence' => 0.9,
        'transaction' => [
            'type' => 'expense',
            'amount_major' => 50_000,
            'currency' => 'UZS',
            'category_hint' => 'food',
            'note' => null,
            'occurred_on' => null,
        ],
        'clarification' => null,
    ])]);
    app()->instance(ClientContract::class, $fake);

    ProcessTelegramUpdate::dispatchSync([
        'message' => [
            'message_id' => 1,
            'chat' => ['id' => 5500],
            'from' => ['id' => 5500, 'language_code' => 'uz'],
            'text' => 'choy 50 ming',
        ],
    ]);

    $msg = $this->telegram->lastSent();
    expect($msg['text'])->toContain('saqlaymi')
        ->and($msg['reply_markup']['inline_keyboard'][0][0]['callback_data'] ?? null)->toBe('tx:confirm');

    /** @var ConversationStore $store */
    $store = app(ConversationStore::class);
    $state = $store->load(5500);
    expect($state->phase)->toBe(ConversationState::PHASE_PENDING_CONFIRM)
        ->and($state->pending?->amountMinor)->toBe(5_000_000);
});

test('clarification request is forwarded to the user', function (): void {
    $fake = OpenAI::fake([intentJson([
        'kind' => 'unknown',
        'confidence' => 0.4,
        'transaction' => null,
        'clarification' => 'Qancha summa edi?',
    ])]);
    app()->instance(ClientContract::class, $fake);

    ProcessTelegramUpdate::dispatchSync([
        'message' => [
            'message_id' => 1,
            'chat' => ['id' => 5500],
            'from' => ['id' => 5500, 'language_code' => 'uz'],
            'text' => 'tovar oldim',
        ],
    ]);

    expect($this->telegram->lastSent()['text'])->toContain('summa');
});
