<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Modules\Bot\Jobs\ProcessTelegramUpdate;
use Modules\Bot\Services\Contracts\TelegramClient;
use Modules\Bot\Services\KeyboardFactory;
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
    $this->user = User::factory()->create(['phone' => '+998994288038', 'telegram_id' => '9900']);
    $this->company = $companies->createForOwner($this->user, 'Acme');
    $this->user->refresh();

    $this->telegram = new FakeTelegramClient;
    app()->instance(TelegramClient::class, $this->telegram);
});

test('"➕ Harajat" sends a hint, no AI call', function (): void {
    ProcessTelegramUpdate::dispatchSync([
        'message' => [
            'message_id' => 1,
            'chat' => ['id' => 9900],
            'from' => ['id' => 9900, 'language_code' => 'uz'],
            'text' => KeyboardFactory::LABEL_ADD_EXPENSE,
        ],
    ]);

    expect($this->telegram->lastSent()['text'])->toContain('Yozing');
});

test('"📊 Bu oy" triggers a Q&A round via AnswerGenerator', function (): void {
    $fake = OpenAI::fake([
        CreateResponse::fake([
            'choices' => [[
                'index' => 0,
                'finish_reason' => 'stop',
                'message' => [
                    'role' => 'assistant',
                    'content' => 'Bu oy sarflagan summangiz: 0 UZS.',
                ],
            ]],
            'usage' => ['prompt_tokens' => 200, 'completion_tokens' => 25, 'total_tokens' => 225],
        ]),
    ]);
    app()->instance(ClientContract::class, $fake);

    ProcessTelegramUpdate::dispatchSync([
        'message' => [
            'message_id' => 2,
            'chat' => ['id' => 9900],
            'from' => ['id' => 9900, 'language_code' => 'uz'],
            'text' => KeyboardFactory::LABEL_THIS_MONTH,
        ],
    ]);

    expect($this->telegram->lastSent()['text'])->toContain('0 UZS');
});
