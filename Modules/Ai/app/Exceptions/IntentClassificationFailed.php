<?php

declare(strict_types=1);

namespace Modules\Ai\Exceptions;

use Throwable;

final class IntentClassificationFailed extends AiException
{
    public static function provider(string $reason, ?Throwable $previous = null): self
    {
        return new self("Intent classification failed: {$reason}", 0, $previous);
    }

    public static function malformedJson(string $raw): self
    {
        $sample = mb_substr($raw, 0, 200);

        return new self("Model returned malformed JSON: {$sample}");
    }
}
