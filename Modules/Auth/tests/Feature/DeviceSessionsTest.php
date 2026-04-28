<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Auth\Services\Contracts\DeviceSessionService;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->devices = app(DeviceSessionService::class);
});

function createSession(int $userId, ?string $id = null, string $ua = 'Mozilla/5.0 (Macintosh) AppleWebKit Chrome/120 Safari/537'): string
{
    $sessionId = $id ?? bin2hex(random_bytes(20));
    DB::table('sessions')->insert([
        'id' => $sessionId,
        'user_id' => $userId,
        'ip_address' => '127.0.0.1',
        'user_agent' => $ua,
        'payload' => base64_encode('test'),
        'last_activity' => time(),
    ]);

    return $sessionId;
}

test('listForUser returns parsed device entries newest-first', function (): void {
    $user = User::factory()->create();

    $current = createSession($user->id, 'current-id');
    sleep(1); // ensure last_activity differs
    createSession($user->id);

    $rows = $this->devices->listForUser($user, $current);

    expect($rows)->toHaveCount(2);
    expect($rows->first()->browser)->toBe('Chrome');
    expect($rows->where('is_current', true)->count())->toBe(1);
});

test('revoke deletes the session row', function (): void {
    $user = User::factory()->create();
    $id = createSession($user->id);

    $this->devices->revoke($user, $id);

    expect(DB::table('sessions')->where('id', $id)->exists())->toBeFalse();
});

test('revoke throws when session does not belong to user', function (): void {
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    $bobsSession = createSession($bob->id);

    $this->devices->revoke($alice, $bobsSession);
})->throws(RuntimeException::class);

test('revokeOthers deletes everything except the kept session', function (): void {
    $user = User::factory()->create();
    $keep = createSession($user->id);
    createSession($user->id);
    createSession($user->id);

    $deleted = $this->devices->revokeOthers($user, $keep);

    expect($deleted)->toBe(2);
    expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(1);
});
