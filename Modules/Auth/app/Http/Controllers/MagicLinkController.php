<?php

declare(strict_types=1);

namespace Modules\Auth\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Modules\Auth\Models\MagicLinkToken;
use Modules\Auth\Services\Contracts\AuthService;

final class MagicLinkController
{
    public function __construct(private readonly AuthService $auth) {}

    public function show(): View
    {
        return view('auth::magic-link.request');
    }

    public function request(Request $request): RedirectResponse|View
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'delivery' => ['nullable', 'in:email,telegram'],
        ]);

        // Hard rate limit per IP to keep the magic-link endpoint from being
        // turned into an email blast. 5 issues per minute is more than any
        // human will hit, well below abuse territory.
        $key = 'magic-link:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return view('auth::magic-link.sent', [
                'email' => $data['email'],
                'rate_limited' => true,
            ]);
        }
        RateLimiter::hit($key, 60);

        $this->auth->issueMagicLink(
            email: $data['email'],
            delivery: $data['delivery'] ?? MagicLinkToken::DELIVERY_EMAIL,
            context: ['ip' => $request->ip(), 'user_agent' => (string) $request->userAgent()],
        );

        return view('auth::magic-link.sent', [
            'email' => $data['email'],
            'rate_limited' => false,
        ]);
    }

    public function consume(Request $request, string $token): RedirectResponse|View
    {
        $user = $this->auth->consumeMagicLink($token);

        if ($user === null) {
            return view('auth::magic-link.invalid');
        }

        // 2FA gate: if the user opted in and has a Telegram chat, route to
        // the challenge page instead of logging them straight in.
        if ($user->twoFactorRequired()) {
            $request->session()->put('auth.two_factor.user_id', $user->id);
            $request->session()->put('auth.two_factor.via', 'magic-link');
            $this->auth->issueTwoFactorCode($user);

            return redirect()->route('auth.two-factor.show');
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard.overview'));
    }
}
