<?php

declare(strict_types=1);

namespace Modules\Ai\Exceptions;

use Throwable;

final class TranscriptionFailed extends AiException
{
    public static function tooLarge(int $bytes, int $maxBytes): self
    {
        return new self("Audio file is {$bytes} bytes; max allowed is {$maxBytes}.");
    }

    public static function tooLong(float $seconds, int $maxSeconds): self
    {
        return new self("Audio duration {$seconds}s exceeds limit of {$maxSeconds}s.");
    }

    public static function fileMissing(string $path): self
    {
        return new self("Audio file not found at: {$path}");
    }

    public static function provider(string $reason, ?Throwable $previous = null): self
    {
        return new self("Whisper request failed: {$reason}", 0, $previous);
    }
}
