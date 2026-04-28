<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Models\TwoFactorCode;
use Modules\Auth\Services\Contracts\AuthService;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->auth = app(AuthService::class);
});

test('issueTwoFactorCode persists hashed code, returns plain code', function (): void {
    $user = User::factory()->create(['telegram_id' => '12345']);

    $plain = $this->auth->issueTwoFactorCode($user);

    expect($plain)->toMatch('/^\d{6}$/');

    $row = TwoFactorCode::query()->where('user_id', $user->id)->first();
    expect($row)->not->toBeNull()
        ->and($row->purpose)->toBe('login')
        ->and($row->expires_at->isFuture())->toBeTrue();
});

test('issueTwoFactorCode throws when user has no Telegram linked', function (): void {
    $user = User::factory()->create(['telegram_id' => null]);

    $this->auth->issueTwoFactorCode($user);
})->throws(RuntimeException::class);

test('verifyTwoFactorCode succeeds with right code and consumes the row', function (): void {
    $user = User::factory()->create(['telegram_id' => '1']);
    $code = $this->auth->issueTwoFactorCode($user);

    expect($this->auth->verifyTwoFactorCode($user, $code))->toBeTrue();

    $row = TwoFactorCode::query()->where('user_id', $user->id)->first();
    expect($row->consumed_at)->not->toBeNull();

    // Second verify with the same code returns false (already consumed).
    expect($this->auth->verifyTwoFactorCode($user, $code))->toBeFalse();
});

test('verifyTwoFactorCode locks out after 5 wrong attempts', function (): void {
    $user = User::factory()->create(['telegram_id' => '1']);
    $code = $this->auth->issueTwoFactorCode($user);

    for ($i = 0; $i < 5; $i++) {
        expect($this->auth->verifyTwoFactorCode($user, '000000'))->toBeFalse();
    }

    // Even the right code fails now — the row is locked.
    expect($this->auth->verifyTwoFactorCode($user, $code))->toBeFalse();
});

test('issuing a fresh code invalidates the previous one', function (): void {
    $user = User::factory()->create(['telegram_id' => '1']);
    $first = $this->auth->issueTwoFactorCode($user);
    $second = $this->auth->issueTwoFactorCode($user);

    expect($this->auth->verifyTwoFactorCode($user, $first))->toBeFalse();
    expect($this->auth->verifyTwoFactorCode($user, $second))->toBeTrue();
});

test('expired code returns false on verify', function (): void {
    $user = User::factory()->create(['telegram_id' => '1']);
    $code = $this->auth->issueTwoFactorCode($user);

    TwoFactorCode::query()->where('user_id', $user->id)
        ->update(['expires_at' => now()->subMinute()]);

    expect($this->auth->verifyTwoFactorCode($user, $code))->toBeFalse();
});
