<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Modules\Bot\Jobs\ProcessTelegramUpdate;
use Modules\Bot\Services\Contracts\TelegramClient;
use Modules\Bot\Tests\FakeTelegramClient;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();
    $this->telegram = new FakeTelegramClient;
    app()->instance(TelegramClient::class, $this->telegram);
});

function contactPayload(int $chatId, string $phone, ?int $sharedUserId): array
{
    return [
        'message' => [
            'message_id' => 1,
            'chat' => ['id' => $chatId],
            'from' => ['id' => $chatId, 'language_code' => 'uz'],
            'contact' => [
                'phone_number' => $phone,
                'user_id' => $sharedUserId,
                'first_name' => 'Demo',
            ],
        ],
    ];
}

test('matching phone links the user and shows menu', function (): void {
    $user = User::factory()->create([
        'name' => 'Aziz',
        'phone' => '+998994288038',
        'language' => 'uz',
    ]);

    ProcessTelegramUpdate::dispatchSync(contactPayload(1234, '998994288038', 1234));

    expect($user->fresh()->telegram_id)->toBe('1234');

    $msg = $this->telegram->lastSent();
    expect($msg['text'])->toContain('Aziz')
        ->and($msg['reply_markup']['keyboard'][0][0]['text'] ?? null)->toBe('➕ Harajat');
});

test('unknown phone is politely rejected', function (): void {
    ProcessTelegramUpdate::dispatchSync(contactPayload(1235, '+998900000000', 1235));

    expect(User::query()->where('telegram_id', '1235')->exists())->toBeFalse();
    expect($this->telegram->texts()[0])->toContain('topilmadi');
});

test('contact shared from a different user is rejected', function (): void {
    User::factory()->create(['phone' => '+998994288038']);

    // sharedUserId !== chatId → impersonation attempt
    ProcessTelegramUpdate::dispatchSync(contactPayload(1236, '+998994288038', 9999));

    expect(User::query()->where('telegram_id', '1236')->exists())->toBeFalse();
});
