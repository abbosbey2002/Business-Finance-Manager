<?php

declare(strict_types=1);

namespace Modules\Auth\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Auth\Services\Contracts\DeviceSessionService;
use RuntimeException;

final class DeviceSessionServiceImpl implements DeviceSessionService
{
    public function listForUser(User $user, ?string $currentSessionId = null): Collection
    {
        $rows = DB::table('sessions')
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get();

        return $rows->map(fn ($row): object => (object) [
            'id' => (string) $row->id,
            'ip' => $row->ip_address !== null ? (string) $row->ip_address : null,
            'user_agent' => $row->user_agent !== null ? (string) $row->user_agent : null,
            'device' => $this->detectDevice((string) ($row->user_agent ?? '')),
            'browser' => $this->detectBrowser((string) ($row->user_agent ?? '')),
            'last_active_at' => Carbon::createFromTimestamp((int) $row->last_activity),
            'is_current' => $currentSessionId !== null && (string) $row->id === $currentSessionId,
        ])->values();
    }

    public function revoke(User $user, string $sessionId): void
    {
        $deleted = DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', $sessionId)
            ->delete();

        if ($deleted === 0) {
            throw new RuntimeException('Session not found or not owned by user.');
        }
    }

    public function revokeOthers(User $user, string $keepSessionId): int
    {
        return DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', $keepSessionId)
            ->delete();
    }

    /**
     * Heuristic device label. Cheap, no UA-parser dep needed for our scale.
     */
    private function detectDevice(string $ua): string
    {
        return match (true) {
            $ua === '' => 'Unknown',
            str_contains($ua, 'iPhone') => 'iPhone',
            str_contains($ua, 'iPad') => 'iPad',
            str_contains($ua, 'Android') && str_contains($ua, 'Mobile') => 'Android phone',
            str_contains($ua, 'Android') => 'Android tablet',
            str_contains($ua, 'Macintosh') => 'Mac',
            str_contains($ua, 'Windows') => 'Windows PC',
            str_contains($ua, 'Linux') => 'Linux PC',
            default => 'Other device',
        };
    }

    private function detectBrowser(string $ua): string
    {
        return match (true) {
            $ua === '' => 'Unknown browser',
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Chrome') => 'Chrome',
            str_contains($ua, 'Safari') => 'Safari',
            str_contains($ua, 'Firefox') => 'Firefox',
            default => 'Other browser',
        };
    }
}
