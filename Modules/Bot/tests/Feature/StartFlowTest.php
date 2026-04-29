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

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();
    $this->telegram = new FakeTelegramClient;
    app()->instance(TelegramClient::class, $this->telegram);
});

test('/start without a linked user asks for the phone contact', function (): void {
    ProcessTelegramUpdate::dispatchSync([
        'message' => [
            'message_id' => 1,
            'chat' => ['id' => 9001],
            'from' => ['id' => 9001, 'language_code' => 'uz'],
            'text' => '/start',
        ],
    ]);

    expect($this->telegram->sent)->toHaveCount(1);
    $msg = $this->telegram->lastSent();
    expect($msg['chat_id'])->toBe(9001)
        ->and($msg['text'])->toContain('Salom')
        ->and($msg['reply_markup']['keyboard'][0][0]['request_contact'] ?? null)->toBeTrue();

    /** @var ConversationStore $store */
    $store = app(ConversationStore::class);
    $state = $store->load(9001);

    expect($state->phase)->toBe(ConversationState::PHASE_AWAITING_PHONE);
});

test('/start when already linked greets and shows the menu', function (): void {
    User::factory()->create([
        'name' => 'Demo',
        'phone' => '+998994288038',
        'telegram_id' => '7777',
    ]);

    ProcessTelegramUpdate::dispatchSync([
        'message' => [
            'message_id' => 1,
            'chat' => ['id' => 7777],
            'from' => ['id' => 7777, 'language_code' => 'uz'],
            'text' => '/start',
        ],
    ]);

    $msg = $this->telegram->lastSent();
    expect($msg['text'])->toContain('Demo')
        ->and($msg['reply_markup']['keyboard'][0][0]['text'] ?? null)->toBe('➕ Harajat');
});
