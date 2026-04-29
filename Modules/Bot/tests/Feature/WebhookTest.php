<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Modules\Bot\Jobs\ProcessTelegramUpdate;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config()->set('telegram-bot.token', 'test-token');
    config()->set('telegram-bot.webhook_secret', 'super-secret');
});

test('rejects an unknown secret with 404', function (): void {
    $response = $this->postJson('/telegram/webhook/wrong-secret', ['update_id' => 1]);

    $response->assertNotFound();
});

test('accepts the right secret and queues the update', function (): void {
    Queue::fake();

    $payload = [
        'update_id' => 42,
        'message' => [
            'message_id' => 1,
            'chat' => ['id' => 5001],
            'from' => ['id' => 5001, 'language_code' => 'uz'],
            'text' => '/start',
        ],
    ];

    $response = $this->postJson('/telegram/webhook/super-secret', $payload);

    $response->assertOk()->assertJson(['ok' => true]);

    Queue::assertPushed(ProcessTelegramUpdate::class, function (ProcessTelegramUpdate $job) use ($payload): bool {
        return $job->payload === $payload;
    });
});
