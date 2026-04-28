<?php

declare(strict_types=1);

namespace Modules\Auth\Services\Contracts;

use App\Models\User;
use Modules\Auth\Models\MagicLinkToken;
use Modules\Auth\Models\TelegramLinkToken;
use Modules\Auth\Providers\AuthServiceProvider;

/**
 * Public surface of the Auth module. Other modules and HTTP controllers bind
 * to this contract; the binding lives in
 * {@see AuthServiceProvider::register}.
 */
interface AuthService
{
    /**
     * Create a new user account. Email must be unique. Password is hashed.
     */
    public function registerUser(string $name, string $email, string $password): User;

    // -----------------------------------------------------------------------
    // Telegram identity binding
    // -----------------------------------------------------------------------

    /**
     * Issue a fresh Telegram-link token used in the bot's `/start <token>`
     * deep-link flow. Tokens expire in 30 minutes.
     */
    public function generateTelegramLinkToken(User $user): TelegramLinkToken;

    /**
     * Atomically consume a Telegram-link token, marking it used and binding
     * the Telegram chat to the matching user. Returns the linked user, or
     * `null` when the token is invalid, expired, or already used.
     *
     * Concurrency-safe: a second call with the same token always returns null.
     */
    public function consumeTelegramLinkToken(string $token, string $telegramId): ?User;

    /**
     * Detach the Telegram chat from the user. Also disables Telegram-2FA
     * because it relies on a linked chat to deliver codes.
     */
    public function unlinkTelegram(User $user): void;

    // -----------------------------------------------------------------------
    // Magic-link sign-in (passwordless)
    // -----------------------------------------------------------------------

    /**
     * Issue a single-use sign-in link for the given email and (best-effort)
     * deliver it via the chosen channel ('email' or 'telegram'). Returns the
     * persisted token row.
     *
     * If the email does not match an existing user, the row is still written
     * (with `user_id = null`) so the controller can return a generic
     * "check your inbox" response without leaking which emails are
     * registered.
     *
     * @param  array{ip?: string, user_agent?: string}  $context
     */
    public function issueMagicLink(string $email, string $delivery = 'email', array $context = []): MagicLinkToken;

    /**
     * Atomically consume a magic-link token. Returns the matching user when
     * the link is valid, fresh, and unused. Subsequent calls with the same
     * token return null.
     */
    public function consumeMagicLink(string $token): ?User;

    // -----------------------------------------------------------------------
    // Two-factor authentication via Telegram
    // -----------------------------------------------------------------------

    /**
     * Generate a fresh 6-digit code for the user, persist its hash, and send
     * the plain code via Telegram. Returns the plain code (test fixtures
     * inspect it; production never sees it).
     *
     * Throws when the user has no linked Telegram account — callers must
     * gate on {@see User::twoFactorRequired}.
     */
    public function issueTwoFactorCode(User $user, string $purpose = 'login'): string;

    /**
     * Verify a user-submitted code. Increments `attempts` on miss; locks the
     * code at MAX_ATTEMPTS and returns false thereafter regardless of the
     * value. On success the code row is marked consumed.
     */
    public function verifyTwoFactorCode(User $user, string $code, string $purpose = 'login'): bool;
}
