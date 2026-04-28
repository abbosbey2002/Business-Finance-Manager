<?php

declare(strict_types=1);

namespace Modules\Auth\Services\Contracts;

use App\Models\User;
use Illuminate\Support\Collection;

interface DeviceSessionService
{
    /**
     * Active sessions for the user, newest activity first.
     *
     * Each entry: {id: string, ip: ?string, user_agent: ?string,
     *              device: string, browser: string, last_active_at: Carbon,
     *              is_current: bool}
     *
     * @return Collection<int, object>
     */
    public function listForUser(User $user, ?string $currentSessionId = null): Collection;

    /**
     * Revoke a specific session by id. Throws if the session does not belong
     * to the user (defense against mis-passed ids in URLs).
     */
    public function revoke(User $user, string $sessionId): void;

    /**
     * Revoke every session except the one passed (typically the current
     * request's session). Used by "log out all other devices".
     */
    public function revokeOthers(User $user, string $keepSessionId): int;
}
