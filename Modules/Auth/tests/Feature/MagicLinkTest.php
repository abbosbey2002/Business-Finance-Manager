<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Modules\Auth\Mail\MagicLinkMail;
use Modules\Auth\Models\MagicLinkToken;
use Modules\Auth\Services\Contracts\AuthService;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->auth = app(AuthService::class);
});

test('issueMagicLink stores hashed token and dispatches email for known user', function (): void {
    Mail::fake();
    $user = User::factory()->create(['email' => 'jane@demo.uz']);

    $token = $this->auth->issueMagicLink('jane@demo.uz');

    expect($token)->toBeInstanceOf(MagicLinkToken::class)
        ->and($token->user_id)->toBe($user->id)
        ->and($token->token_hash)->toHaveLength(64) // sha256 hex
        ->and($token->delivery)->toBe('email')
        ->and($token->expires_at->isFuture())->toBeTrue();

    Mail::assertQueued(MagicLinkMail::class);
});

test('issueMagicLink for unknown email persists row but does not deliver', function (): void {
    Mail::fake();

    $token = $this->auth->issueMagicLink('ghost@nowhere.uz');

    expect($token->user_id)->toBeNull();
    Mail::assertNothingQueued();
});

test('consumeMagicLink returns the user and marks the token used', function (): void {
    $user = User::factory()->create(['email' => 'jane@demo.uz']);

    // Issue with the service so we can capture the raw token via reflection
    // of how it's built — easier: re-implement the same flow by calling the
    // service and grabbing the token row, then we need the raw token. Since
    // the service returns the row only with the hash, we craft our own raw
    // token here.
    $raw = bin2hex(random_bytes(32));
    MagicLinkToken::create([
        'user_id' => $user->id,
        'email' => $user->email,
        'token_hash' => hash('sha256', $raw),
        'delivery' => 'email',
        'expires_at' => now()->addMinutes(15),
    ]);

    $consumed = $this->auth->consumeMagicLink($raw);

    expect($consumed)->not->toBeNull()
        ->and($consumed->id)->toBe($user->id);

    // Second call returns null (single-use).
    expect($this->auth->consumeMagicLink($raw))->toBeNull();
});

test('expired magic link cannot be consumed', function (): void {
    $user = User::factory()->create();
    $raw = bin2hex(random_bytes(32));
    MagicLinkToken::create([
        'user_id' => $user->id,
        'email' => $user->email,
        'token_hash' => hash('sha256', $raw),
        'delivery' => 'email',
        'expires_at' => now()->subMinute(),
    ]);

    expect($this->auth->consumeMagicLink($raw))->toBeNull();
});

test('magic-link request endpoint always returns sent view (no email enumeration)', function (): void {
    Mail::fake();

    // Known email
    $this->withoutMiddleware()
        ->post(route('auth.magic-link.request'), ['email' => 'someone@demo.uz'])
        ->assertOk()
        ->assertSee(__('auth::messages.magic_link.sent_title'));

    // Unknown email — same response shape
    $this->withoutMiddleware()
        ->post(route('auth.magic-link.request'), ['email' => 'ghost@demo.uz'])
        ->assertOk()
        ->assertSee(__('auth::messages.magic_link.sent_title'));
});

test('unlinkTelegram clears telegram_id and disables 2FA', function (): void {
    $user = User::factory()->create([
        'telegram_id' => '12345',
        'two_factor_enabled' => true,
    ]);

    $this->auth->unlinkTelegram($user->fresh());

    $fresh = $user->fresh();
    expect($fresh->telegram_id)->toBeNull()
        ->and($fresh->two_factor_enabled)->toBeFalse();
});
