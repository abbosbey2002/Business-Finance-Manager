<?php

declare(strict_types=1);

namespace Modules\Ai\Exceptions;

use Throwable;

final class AnswerGenerationFailed extends AiException
{
    public static function provider(string $reason, ?Throwable $previous = null): self
    {
        return new self("Answer generation failed: {$reason}", 0, $previous);
    }

    public static function toolLoopExceeded(int $rounds): self
    {
        return new self("Tool-call loop exceeded {$rounds} rounds without producing an answer.");
    }

    public static function unknownTool(string $name): self
    {
        return new self("Model invoked unknown tool: {$name}");
    }
}
