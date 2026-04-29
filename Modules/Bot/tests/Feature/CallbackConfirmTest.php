<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Modules\Bot\DTOs\ConversationState;
use Modules\Bot\DTOs\PendingTransaction;
use Modules\Bot\Jobs\ProcessTelegramUpdate;
use Modules\Bot\Services\Contracts\ConversationStore;
use Modules\Bot\Services\Contracts\TelegramClient;
use Modules\Bot\Tests\FakeTelegramClient;
use Modules\Category\Services\Contracts\CategoryService;
use Modules\Company\Services\Contracts\CompanyService;
use Modules\Transaction\Models\Transaction;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();
    app(CategoryService::class)->seedSystemDefaults();

    /** @var CompanyService $companies */
    $companies = app(CompanyService::class);
    $this->user = User::factory()->create(['phone' => '+998994288038', 'telegram_id' => '6600']);
    $this->company = $companies->createForOwner($this->user, 'Acme');
    $this->user->refresh();

    $this->telegram = new FakeTelegramClient;
    app()->instance(TelegramClient::class, $this->telegram);

    /** @var ConversationStore $store */
    $store = app(ConversationStore::class);
    $store->save(6600, new ConversationState(
        ConversationState::PHASE_PENDING_CONFIRM,
        new PendingTransaction(
            type: 'expense',
            amountMinor: 50_000,
            currency: 'UZS',
            categoryHint: 'food',
            note: null,
            occurredOn: null,
            source: 'text',
            sourceText: 'choy 500',
        ),
    ));
});

function callbackPayload(int $chatId, string $data, int $messageId = 99): array
{
    return [
        'callback_query' => [
            'id' => 'cb-1',
            'from' => ['id' => $chatId, 'language_code' => 'uz'],
            'data' => $data,
            'message' => [
                'message_id' => $messageId,
                'chat' => ['id' => $chatId],
            ],
        ],
    ];
}

test('confirm callback creates the transaction and clears state', function (): void {
    ProcessTelegramUpdate::dispatchSync(callbackPayload(6600, 'tx:confirm'));

    expect(Transaction::query()->count())->toBe(1);

    $tx = Transaction::query()->first();
    expect($tx->type)->toBe('expense')
        ->and($tx->amount_minor)->toBe(50_000)
        ->and($tx->source)->toBe(Transaction::SOURCE_BOT);

    /** @var ConversationStore $store */
    $store = app(ConversationStore::class);
    expect($store->load(6600)->phase)->toBe(ConversationState::PHASE_IDLE);

    expect($this->telegram->callbacksAcked)->toHaveCount(1);
    expect($this->telegram->edited[0]['text'])->toContain('Saqlandi');
});

test('cancel callback drops state without writing a transaction', function (): void {
    ProcessTelegramUpdate::dispatchSync(callbackPayload(6600, 'tx:cancel'));

    expect(Transaction::query()->count())->toBe(0);

    /** @var ConversationStore $store */
    $store = app(ConversationStore::class);
    expect($store->load(6600)->phase)->toBe(ConversationState::PHASE_IDLE);

    expect($this->telegram->edited[0]['text'])->toContain('Bekor qilindi');
});

test('callback without pending state is silently acked', function (): void {
    /** @var ConversationStore $store */
    $store = app(ConversationStore::class);
    $store->clear(6600);

    ProcessTelegramUpdate::dispatchSync(callbackPayload(6600, 'tx:confirm'));

    expect(Transaction::query()->count())->toBe(0);
    expect($this->telegram->callbacksAcked)->toHaveCount(1);
});
