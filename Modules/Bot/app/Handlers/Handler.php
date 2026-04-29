<?php

declare(strict_types=1);

namespace Modules\Bot\Handlers;

use App\Models\User;
use Modules\Bot\DTOs\Update;

/**
 * Every concrete handler takes the parsed Telegram update and the resolved
 * (or `null` if not yet linked) user, and produces side-effects through the
 * Telegram client. Handlers MUST NOT throw on user-input errors — they reply
 * with a friendly message instead. The dispatcher catches genuine bugs and
 * sends a generic "something went wrong" response.
 */
interface Handler
{
    public function handle(Update $update, ?User $user): void;
}
