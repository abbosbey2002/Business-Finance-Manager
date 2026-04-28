<?php

declare(strict_types=1);

namespace Modules\Ai\Services\Contracts;

use Modules\Ai\DTOs\TranscriptionResult;
use Modules\Company\Models\Company;

interface TranscriptionService
{
    /**
     * Transcribe an audio file (typically a Telegram voice OGG) into text.
     *
     * Implementations must:
     *  - reject files larger than `ai.whisper_max_bytes`
     *  - reject audio longer than `ai.whisper_max_seconds`
     *  - charge the per-company budget via BudgetGuard
     *  - throw \Modules\Ai\Exceptions\TranscriptionFailed on any provider error
     *
     * @param  string  $filePath  Absolute path on local disk.
     * @param  ?string  $language  ISO-639-1 hint ("uz", "ru", "en"). Optional — Whisper
     *                             auto-detects but the hint improves accuracy.
     */
    public function transcribe(Company $company, string $filePath, ?string $language = null): TranscriptionResult;
}
