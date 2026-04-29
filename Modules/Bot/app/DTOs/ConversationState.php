<?php

declare(strict_types=1);

namespace Modules\Bot\DTOs;

/**
 * Per-chat conversational state.
 *
 * The bot only remembers what is needed to make the *next* message coherent:
 *   - whether we are waiting for a phone share (`PHASE_AWAITING_PHONE`)
 *   - whether a parsed transaction is queued for confirmation
 *     (`PHASE_PENDING_CONFIRM` + populated `pending`)
 *
 * Everything else (recent Q&A, history) is kept in the database, not in the
 * conversation cache. Keeping the surface tiny prevents the bot from drifting
 * into a half-broken half-state on the next user turn.
 */
final class ConversationState
{
    public const PHASE_IDLE = 'idle';

    public const PHASE_AWAITING_PHONE = 'awaiting_phone';

    public const PHASE_PENDING_CONFIRM = 'pending_confirm';

    public function __construct(
        public string $phase = self::PHASE_IDLE,
        public ?PendingTransaction $pending = null,
    ) {}

    public function isAwaitingPhone(): bool
    {
        return $this->phase === self::PHASE_AWAITING_PHONE;
    }

    public function isPendingConfirm(): bool
    {
        return $this->phase === self::PHASE_PENDING_CONFIRM && $this->pending !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'phase' => $this->phase,
            'pending' => $this->pending?->toArray(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $phase = is_string($data['phase'] ?? null) ? (string) $data['phase'] : self::PHASE_IDLE;
        $pending = is_array($data['pending'] ?? null) ? PendingTransaction::fromArray($data['pending']) : null;

        return new self($phase, $pending);
    }
}
