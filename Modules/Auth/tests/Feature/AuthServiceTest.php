<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Services\Contracts\AuthService;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->auth = app(AuthService::class);
});

test('registerUser hashes the password', function (): void {
    $user = $this->auth->registerUser('Ali', 'ali@demo.uz', 'secret123');

    expect($user)->toBeInstanceOf(User::class)
        ->and($user->email)->toBe('ali@demo.uz')
        ->and(Hash::check('secret123', $user->password))->toBeTrue();
});

test('telegram link token can be consumed exactly once', function (): void {
    $user = User::factory()->create();
    $token = $this->auth->generateTelegramLinkToken($user);

    $linked = $this->auth->consumeTelegramLinkToken($token->token, '12345');
    expect($linked)->not->toBeNull()
        ->and($linked->telegram_id)->toBe('12345');

    // Second use rejected.
    $second = $this->auth->consumeTelegramLinkToken($token->token, '67890');
    expect($second)->toBeNull();
});
