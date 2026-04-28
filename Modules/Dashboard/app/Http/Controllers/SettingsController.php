<?php

declare(strict_types=1);

namespace Modules\Dashboard\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Auth\Models\TelegramLinkToken;
use Modules\Auth\Services\Contracts\AuthService;
use Modules\Auth\Services\Contracts\DeviceSessionService;

final class SettingsController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly DeviceSessionService $devices,
    ) {}

    public function __invoke(Request $request): View
    {
        $user = $request->user();

        // Generate (or reuse a fresh) link token only when the user is not yet
        // linked to Telegram. We do not invalidate older tokens here — the
        // controller endpoint /settings/telegram/refresh handles that.
        $linkToken = null;
        if ($user->telegram_id === null) {
            /** @var TelegramLinkToken|null $existing */
            $existing = TelegramLinkToken::query()
                ->where('user_id', $user->id)
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->orderByDesc('id')
                ->first();

            $linkToken = $existing ?? $this->auth->generateTelegramLinkToken($user);
        }

        return view('dashboard::pages.settings', [
            'user' => $user,
            'company' => $user->currentCompany,
            'link_token' => $linkToken,
            'devices' => $this->devices->listForUser($user, $request->session()->getId()),
        ]);
    }
}
