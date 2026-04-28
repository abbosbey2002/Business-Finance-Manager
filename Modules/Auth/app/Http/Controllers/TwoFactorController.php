<?php

declare(strict_types=1);

namespace Modules\Auth\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\Auth\Services\Contracts\AuthService;

final class TwoFactorController
{
    public function __construct(private readonly AuthService $auth) {}

    public function show(Request $request): RedirectResponse|View
    {
        $user = $this->pendingUser($request);
        if ($user === null) {
            return redirect()->route('auth.login');
        }

        return view('auth::two-factor.challenge', [
            'masked_telegram' => $this->maskTelegram((string) $user->telegram_id),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if ($user === null) {
            return redirect()->route('auth.login');
        }

        $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        if (! $this->auth->verifyTwoFactorCode($user, (string) $request->input('code'))) {
            throw ValidationException::withMessages([
                'code' => __('auth::messages.two_factor.invalid_code'),
            ]);
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();
        $request->session()->forget(['auth.two_factor.user_id', 'auth.two_factor.via']);

        return redirect()->intended(route('dashboard.overview'));
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if ($user === null) {
            return redirect()->route('auth.login');
        }

        $this->auth->issueTwoFactorCode($user);

        return back()->with('toast', [
            'type' => 'success',
            'message' => __('auth::messages.two_factor.code_resent'),
        ]);
    }

    private function pendingUser(Request $request): ?User
    {
        $userId = $request->session()->get('auth.two_factor.user_id');
        if (! is_int($userId)) {
            return null;
        }

        return User::query()->find($userId);
    }

    private function maskTelegram(string $telegramId): string
    {
        $tail = mb_substr($telegramId, -3);

        return '••••'.$tail;
    }
}
