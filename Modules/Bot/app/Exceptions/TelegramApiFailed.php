<?php

declare(strict_types=1);

namespace Modules\Bot\Exceptions;

use Throwable;

final class TelegramApiFailed extends BotException
{
    public static function from(string $reason, ?Throwable $previous = null): self
    {
        return new self("Telegram API call failed: {$reason}", 0, $previous);
    }
}
