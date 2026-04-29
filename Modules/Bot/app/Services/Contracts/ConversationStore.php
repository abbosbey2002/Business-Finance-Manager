<?php

declare(strict_types=1);

namespace Modules\Bot\Services\Contracts;

use Modules\Bot\DTOs\ConversationState;

interface ConversationStore
{
    public function load(int $chatId): ConversationState;

    public function save(int $chatId, ConversationState $state): void;

    public function clear(int $chatId): void;
}
