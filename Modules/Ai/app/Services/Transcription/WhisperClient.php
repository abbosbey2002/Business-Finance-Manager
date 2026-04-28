<?php

declare(strict_types=1);

namespace Modules\Ai\Services\Transcription;

use Illuminate\Support\Facades\Log;
use Modules\Ai\DTOs\TranscriptionResult;
use Modules\Ai\Exceptions\TranscriptionFailed;
use Modules\Ai\Services\Contracts\TranscriptionService;
use Modules\Ai\Support\BudgetGuard;
use Modules\Company\Models\Company;
use OpenAI\Contracts\ClientContract;
use OpenAI\Exceptions\ErrorException;
use OpenAI\Exceptions\TransporterException;
use OpenAI\Responses\Audio\TranscriptionResponse;
use Throwable;

/**
 * Audio → text via OpenAI Whisper.
 *
 * Bounds we enforce locally before paying OpenAI:
 *   - file must exist and be readable
 *   - file size <= ai.whisper_max_bytes (default 25 MB — Whisper's own hard cap)
 *   - duration <= ai.whisper_max_seconds (default 60s — cost guard for the bot)
 *
 * Duration is read from the response (`verbose_json` format). For files where
 * Whisper does not return a duration we fall back to a conservative estimate
 * from the file size (assuming ~16 KiB/s for typical Telegram OGG/Opus voice).
 */
final class WhisperClient implements TranscriptionService
{
    public function __construct(
        private readonly ClientContract $openai,
        private readonly BudgetGuard $budget,
        private readonly string $model,
        private readonly int $maxBytes,
        private readonly int $maxSeconds,
    ) {}

    public function transcribe(Company $company, string $filePath, ?string $language = null): TranscriptionResult
    {
        $this->assertReadable($filePath);
        $this->assertWithinSize($filePath);
        $this->budget->assertHasBudget($company);

        $params = [
            'model' => $this->model,
            'file' => $this->openFileStream($filePath),
            'response_format' => 'verbose_json',
        ];

        if ($language !== null) {
            $params['language'] = $language;
        }

        $response = $this->callOpenAi($params);

        $duration = $response->duration ?? $this->estimateDurationFromSize($filePath);

        if ($duration > $this->maxSeconds) {
            throw TranscriptionFailed::tooLong($duration, $this->maxSeconds);
        }

        $this->budget->recordWhisperUsage($company, max($duration, 0.0) / 60.0);

        $text = trim($response->text);

        return new TranscriptionResult(
            text: $text,
            language: $response->language,
            durationSeconds: $duration,
        );
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function callOpenAi(array $params): TranscriptionResponse
    {
        try {
            return $this->openai->audio()->transcribe($params);
        } catch (ErrorException $e) {
            Log::warning('Whisper provider error', ['error' => $e->getMessage()]);
            throw TranscriptionFailed::provider($e->getMessage(), $e);
        } catch (TransporterException $e) {
            Log::warning('Whisper transport error', ['error' => $e->getMessage()]);
            throw TranscriptionFailed::provider("transport: {$e->getMessage()}", $e);
        } catch (Throwable $e) {
            Log::error('Whisper unexpected error', ['error' => $e->getMessage()]);
            throw TranscriptionFailed::provider("unexpected: {$e->getMessage()}", $e);
        }
    }

    private function assertReadable(string $filePath): void
    {
        if (! is_file($filePath) || ! is_readable($filePath)) {
            throw TranscriptionFailed::fileMissing($filePath);
        }
    }

    private function assertWithinSize(string $filePath): void
    {
        $size = filesize($filePath);

        if ($size === false) {
            throw TranscriptionFailed::fileMissing($filePath);
        }

        if ($size > $this->maxBytes) {
            throw TranscriptionFailed::tooLarge($size, $this->maxBytes);
        }
    }

    /**
     * @return resource
     */
    private function openFileStream(string $filePath)
    {
        $stream = fopen($filePath, 'rb');

        if ($stream === false) {
            throw TranscriptionFailed::fileMissing($filePath);
        }

        return $stream;
    }

    private function estimateDurationFromSize(string $filePath): float
    {
        $size = filesize($filePath);

        if ($size === false || $size <= 0) {
            return 0.0;
        }

        // Telegram voice notes (OGG/Opus, mono, ~16 kbps) ≈ 2 KB/s.
        return round($size / 2048, 2);
    }
}
