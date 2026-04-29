<?php

declare(strict_types=1);

namespace Modules\Bot\Services\ConversationStore;

use Illuminate\Contracts\Cache\Repository;
use Modules\Bot\DTOs\ConversationState;
use Modules\Bot\Services\Contracts\ConversationStore;

/**
 * Cache-backed (Redis in prod, array in tests) conversation state store.
 *
 * One key per chat, TTL controlled by the module config. Empty (idle, no
 * pending) states are evicted explicitly to avoid hot-but-meaningless keys.
 */
final class CacheConversationStore implements ConversationStore
{
    public function __construct(
        private readonly Repository $cache,
        private readonly int $ttlSeconds,
    ) {}

    public function load(int $chatId): ConversationState
    {
        /** @var array<string, mixed>|null $raw */
        $raw = $this->cache->get($this->key($chatId));

        if (! is_array($raw)) {
            return new ConversationState;
        }

        return ConversationState::fromArray($raw);
    }

    public function save(int $chatId, ConversationState $state): void
    {
        $isEmpty = $state->phase === ConversationState::PHASE_IDLE && $state->pending === null;

        if ($isEmpty) {
            $this->cache->forget($this->key($chatId));

            return;
        }

        $this->cache->put($this->key($chatId), $state->toArray(), $this->ttlSeconds);
    }

    public function clear(int $chatId): void
    {
        $this->cache->forget($this->key($chatId));
    }

    private function key(int $chatId): string
    {
        return "bot:state:chat:{$chatId}";
    }
}
