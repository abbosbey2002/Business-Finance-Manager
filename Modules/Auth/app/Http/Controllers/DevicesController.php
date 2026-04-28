<?php

declare(strict_types=1);

namespace Modules\Auth\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Auth\Services\Contracts\DeviceSessionService;

final class DevicesController
{
    public function __construct(private readonly DeviceSessionService $devices) {}

    public function destroy(Request $request, string $sessionId): RedirectResponse
    {
        $this->devices->revoke($request->user(), $sessionId);

        return back()->with('toast', [
            'type' => 'success',
            'message' => __('auth::messages.devices.revoked'),
        ]);
    }

    public function destroyOthers(Request $request): RedirectResponse
    {
        $count = $this->devices->revokeOthers(
            $request->user(),
            $request->session()->getId(),
        );

        return back()->with('toast', [
            'type' => 'success',
            'message' => __('auth::messages.devices.others_revoked', ['count' => $count]),
        ]);
    }
}
