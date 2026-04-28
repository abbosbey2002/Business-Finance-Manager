<?php

declare(strict_types=1);

namespace Modules\Auth\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\Auth\Services\Contracts\AuthService;

final class SessionController
{
    public function __construct(private readonly AuthService $auth) {}

    public function showLogin(): View
    {
        return view('auth::login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::validate($credentials)) {
            throw ValidationException::withMessages([
                'email' => __('auth::messages.invalid_credentials'),
            ]);
        }

        $user = Auth::getProvider()->retrieveByCredentials($credentials);
        if ($user === null) {
            throw ValidationException::withMessages([
                'email' => __('auth::messages.invalid_credentials'),
            ]);
        }

        // 2FA gate — if enabled, do NOT log in yet. Stash the user id in the
        // session and redirect to the challenge page.
        if ($user->twoFactorRequired()) {
            $request->session()->put('auth.two_factor.user_id', $user->id);
            $request->session()->put('auth.two_factor.via', 'password');
            $this->auth->issueTwoFactorCode($user);

            return redirect()->route('auth.two-factor.show');
        }

        Auth::login($user, (bool) $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard.overview'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('auth.login');
    }
}
