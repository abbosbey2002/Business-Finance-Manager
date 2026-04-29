<?php

declare(strict_types=1);

use Modules\Bot\DTOs\Update;

test('parses /start command with payload', function (): void {
    $update = Update::fromPayload([
        'message' => [
            'message_id' => 1,
            'chat' => ['id' => 100, 'type' => 'private'],
            'from' => ['id' => 100, 'language_code' => 'ru'],
            'text' => '/start link-abc',
        ],
    ]);

    expect($update->kind)->toBe(Update::KIND_COMMAND)
        ->and($update->command)->toBe('start')
        ->and($update->commandArgs)->toBe('link-abc')
        ->and($update->chatId)->toBe(100)
        ->and($update->languageCode)->toBe('ru');
});

test('strips @BotName from commands', function (): void {
    $update = Update::fromPayload([
        'message' => [
            'message_id' => 2,
            'chat' => ['id' => 100],
            'from' => ['id' => 100],
            'text' => '/help@MyBot',
        ],
    ]);

    expect($update->command)->toBe('help');
});

test('parses voice message with file_id and duration', function (): void {
    $update = Update::fromPayload([
        'message' => [
            'message_id' => 3,
            'chat' => ['id' => 200],
            'from' => ['id' => 200],
            'voice' => ['file_id' => 'voice123', 'duration' => 7],
        ],
    ]);

    expect($update->kind)->toBe(Update::KIND_VOICE)
        ->and($update->voiceFileId)->toBe('voice123')
        ->and($update->voiceDurationSeconds)->toBe(7);
});

test('photo picks largest variant', function (): void {
    $update = Update::fromPayload([
        'message' => [
            'message_id' => 4,
            'chat' => ['id' => 300],
            'from' => ['id' => 300],
            'photo' => [
                ['file_id' => 'small', 'file_size' => 1024],
                ['file_id' => 'medium', 'file_size' => 4096],
                ['file_id' => 'large', 'file_size' => 16_384],
            ],
            'caption' => 'cafe receipt',
        ],
    ]);

    expect($update->kind)->toBe(Update::KIND_PHOTO)
        ->and($update->photoFileId)->toBe('large')
        ->and($update->photoCaption)->toBe('cafe receipt');
});

test('contact share extracts phone and shared user id', function (): void {
    $update = Update::fromPayload([
        'message' => [
            'message_id' => 5,
            'chat' => ['id' => 400],
            'from' => ['id' => 400],
            'contact' => [
                'phone_number' => '998994288038',
                'user_id' => 400,
                'first_name' => 'Demo',
            ],
        ],
    ]);

    expect($update->kind)->toBe(Update::KIND_CONTACT)
        ->and($update->contactPhone)->toBe('998994288038')
        ->and($update->contactSharedUserId)->toBe(400);
});

test('callback query unwraps the inline button', function (): void {
    $update = Update::fromPayload([
        'callback_query' => [
            'id' => 'cb-1',
            'from' => ['id' => 500, 'language_code' => 'en'],
            'data' => 'tx:confirm',
            'message' => [
                'message_id' => 99,
                'chat' => ['id' => 500],
            ],
        ],
    ]);

    expect($update->kind)->toBe(Update::KIND_CALLBACK)
        ->and($update->callbackData)->toBe('tx:confirm')
        ->and($update->callbackQueryId)->toBe('cb-1')
        ->and($update->messageId)->toBe(99)
        ->and($update->languageCode)->toBe('en');
});
