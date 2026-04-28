<?php

declare(strict_types=1);

namespace Modules\Ai\DTOs;

/**
 * Result of a Whisper transcription. Pure data — no I/O.
 */
final readonly class TranscriptionResult
{
    public function __construct(
        public string $text,
        public ?string $language = null,
        public ?float $durationSeconds = null,
    ) {}
}
