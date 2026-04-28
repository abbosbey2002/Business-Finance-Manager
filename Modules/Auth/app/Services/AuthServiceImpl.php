<?php

declare(strict_types=1);

namespace Modules\Auth\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Modules\Auth\Mail\MagicLinkMail;
use Modules\Auth\Models\MagicLinkToken;
use Modules\Auth\Models\TelegramLinkToken;
use Modules\Auth\Models\TwoFactorCode;
use Modules\Auth\Notifications\TelegramNotifier;
use Modules\Auth\Services\Contracts\AuthService;
use RuntimeException;

final class AuthServiceImpl implements AuthService
{
    /** Telegram-link tokens are short-lived. 30 minutes is enough for the
     * onboarding deep-link tap. */
    private const TELEGRAM_LINK_TTL_MINUTES = 30;

    /** Magic links are valid for 15 minutes — long enough to switch tabs and
     * read an email, short enough that a forwarded message does little harm. */
    private const MAGIC_LINK_TTL_MINUTES = 15;

    /** 2FA codes self-destruct after 5 minutes. */
    private const TWO_FACTOR_TTL_MINUTES = 5;

    public function __construct(private readonly TelegramNotifier $telegram) {}

    public function registerUser(string $name, string $email, string $password): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
        ]);
    }

    // ------------------------------------------------------------------
    // Telegram binding
    // ------------------------------------------------------------------

    public function generateTelegramLinkToken(User $user): TelegramLinkToken
    {
        return TelegramLinkToken::create([
            'user_id' => $user->id,
            'token' => $this->generateUniqueLinkToken(),
            'expires_at' => now()->addMinutes(self::TELEGRAM_LINK_TTL_MINUTES),
        ]);
    }

    public function consumeTelegramLinkToken(string $token, string $telegramId): ?User
    {
        return DB::transaction(function () use ($token, $telegramId): ?User {
            /** @var TelegramLinkToken|null $record */
            $record = TelegramLinkToken::query()
                ->where('token', $token)
                ->lockForUpdate()
                ->first();

            if ($record === null || ! $record->isUsable()) {
                return null;
            }

            $record->forceFill(['used_at' => now()])->save();

            /** @var User|null $user */
            $user = User::query()->find($record->user_id);
            if ($user === null) {
                return null;
            }

            $user->forceFill(['telegram_id' => $telegramId])->save();

            return $user;
        });
    }

    public function unlinkTelegram(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->forceFill([
                'telegram_id' => null,
                'two_factor_enabled' => false,
            ])->save();

            // Invalidate any outstanding link tokens so a stale `/start <t>`
            // does not silently re-bind.
            TelegramLinkToken::query()
                ->where('user_id', $user->id)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);
        });
    }

    // ------------------------------------------------------------------
    // Magic links
    // ------------------------------------------------------------------

    public function issueMagicLink(string $email, string $delivery = MagicLinkToken::DELIVERY_EMAIL, array $context = []): MagicLinkToken
    {
        if (! in_array($delivery, [MagicLinkToken::DELIVERY_EMAIL, MagicLinkToken::DELIVERY_TELEGRAM], true)) {
            throw new RuntimeException("Unknown magic-link delivery '{$delivery}'.");
        }

        $email = mb_strtolower(trim($email));
        $rawToken = $this->generateRawMagicToken();

        /** @var User|null $user */
        $user = User::query()->where('email', $email)->first();

        $token = MagicLinkToken::create([
            'user_id' => $user?->id,
            'email' => $email,
            'token_hash' => hash('sha256', $rawToken),
            'delivery' => $delivery,
            'ip_address' => $context['ip'] ?? null,
            'user_agent' => $context['user_agent'] ?? null,
            'expires_at' => now()->addMinutes(self::MAGIC_LINK_TTL_MINUTES),
        ]);

        // Only deliver the link when the email matches a real user — this is
        // what keeps email enumeration off the table. Callers always render
        // the same generic "check your email" response either way.
        if ($user !== null) {
            $url = url(route('auth.magic-link.consume', ['token' => $rawToken], absolute: true));
            $this->deliverMagicLink($user, $url, $delivery);
        } else {
            Log::info('Magic link issued for unknown email — no delivery attempted', [
                'email' => $email,
            ]);
        }

        return $token;
    }

    public function consumeMagicLink(string $token): ?User
    {
        $hash = hash('sha256', $token);

        return DB::transaction(function () use ($hash): ?User {
            /** @var MagicLinkToken|null $record */
            $record = MagicLinkToken::query()
                ->where('token_hash', $hash)
                ->lockForUpdate()
                ->first();

            if ($record === null || ! $record->isUsable() || $record->user_id === null) {
                return null;
            }

            $record->forceFill(['consumed_at' => now()])->save();

            return User::query()->find($record->user_id);
        });
    }

    // ------------------------------------------------------------------
    // Two-factor codes (Telegram-delivered)
    // ------------------------------------------------------------------

    public function issueTwoFactorCode(User $user, string $purpose = TwoFactorCode::PURPOSE_LOGIN): string
    {
        if ($user->telegram_id === null) {
            throw new RuntimeException(
                "Cannot issue 2FA code: user {$user->id} has no Telegram linked."
            );
        }

        // Invalidate any older unconsumed codes for the same purpose so a
        // user receiving multiple codes only ever has the latest one work.
        TwoFactorCode::query()
            ->where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $plainCode = (string) random_int(100_000, 999_999);

        TwoFactorCode::create([
            'user_id' => $user->id,
            'code_hash' => Hash::make($plainCode),
            'purpose' => $purpose,
            'expires_at' => now()->addMinutes(self::TWO_FACTOR_TTL_MINUTES),
        ]);

        $this->telegram->send(
            $user->telegram_id,
            __('auth::messages.two_factor.telegram_message', [
                'app' => config('app.name'),
                'code' => $plainCode,
                'minutes' => self::TWO_FACTOR_TTL_MINUTES,
            ]),
        );

        return $plainCode;
    }

    public function verifyTwoFactorCode(User $user, string $code, string $purpose = TwoFactorCode::PURPOSE_LOGIN): bool
    {
        return DB::transaction(function () use ($user, $code, $purpose): bool {
            /** @var TwoFactorCode|null $record */
            $record = TwoFactorCode::query()
                ->where('user_id', $user->id)
                ->where('purpose', $purpose)
                ->whereNull('consumed_at')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($record === null || ! $record->isUsable()) {
                return false;
            }

            if (! Hash::check($code, $record->code_hash)) {
                $record->increment('attempts');

                return false;
            }

            $record->forceFill(['consumed_at' => now()])->save();

            return true;
        });
    }

    // ------------------------------------------------------------------
    // Internal helpers
    // ------------------------------------------------------------------

    private function deliverMagicLink(User $user, string $url, string $delivery): void
    {
        if ($delivery === MagicLinkToken::DELIVERY_TELEGRAM && $user->telegram_id !== null) {
            $this->telegram->send(
                $user->telegram_id,
                __('auth::messages.magic_link.telegram_message', [
                    'app' => config('app.name'),
                    'url' => $url,
                    'minutes' => self::MAGIC_LINK_TTL_MINUTES,
                ]),
            );

            return;
        }

        // Default to email even if the user asked for Telegram but isn't
        // linked — better to deliver than to silently drop.
        Mail::to($user->email)->queue(
            new MagicLinkMail(
                url: $url,
                userName: $user->name,
                expiresInMinutes: self::MAGIC_LINK_TTL_MINUTES,
            ),
        );
    }

    private function generateUniqueLinkToken(): string
    {
        do {
            $candidate = Str::random(48);
        } while (TelegramLinkToken::query()->where('token', $candidate)->exists());

        return $candidate;
    }

    private function generateRawMagicToken(): string
    {
        // 64-char URL-safe random string. Stored only as SHA-256 hash —
        // collisions are vanishingly unlikely so we don't bother probing.
        return Str::random(64);
    }
}
