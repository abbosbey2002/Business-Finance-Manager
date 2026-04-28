<?php

declare(strict_types=1);

namespace Modules\Auth\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Auth\Services\Contracts\AuthService;

final class TelegramBindingController
{
    public function __construct(private readonly AuthService $auth) {}

    /**
     * Issue a fresh deep-link token. Settings page renders the actual link;
     * this endpoint is for "regenerate" if the user wants a new one.
     */
    public function refresh(Request $request): RedirectResponse
    {
        $this->auth->generateTelegramLinkToken($request->user());

        return back()->with('toast', [
            'type' => 'success',
            'message' => __('auth::messages.telegram.link_refreshed'),
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->auth->unlinkTelegram($request->user());

        return back()->with('toast', [
            'type' => 'success',
            'message' => __('auth::messages.telegram.unlinked'),
        ]);
    }

    public function toggleTwoFactor(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasTelegramLinked()) {
            return back()->with('toast', [
                'type' => 'error',
                'message' => __('auth::messages.two_factor.requires_telegram'),
            ]);
        }

        $user->forceFill(['two_factor_enabled' => ! $user->two_factor_enabled])->save();

        return back()->with('toast', [
            'type' => 'success',
            'message' => $user->two_factor_enabled
                ? __('auth::messages.two_factor.enabled')
                : __('auth::messages.two_factor.disabled'),
        ]);
    }
}
