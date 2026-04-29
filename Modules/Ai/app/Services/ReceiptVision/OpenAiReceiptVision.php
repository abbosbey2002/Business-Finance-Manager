<?php

declare(strict_types=1);

namespace Modules\Ai\Services\ReceiptVision;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use JsonException;
use Modules\Ai\DTOs\Intent;
use Modules\Ai\Exceptions\IntentClassificationFailed;
use Modules\Ai\Services\Contracts\ReceiptVision;
use Modules\Ai\Support\BudgetGuard;
use Modules\Company\Models\Company;
use OpenAI\Contracts\ClientContract;
use OpenAI\Exceptions\ErrorException;
use OpenAI\Exceptions\TransporterException;
use Throwable;

/**
 * Reads a receipt photo via gpt-4o-mini vision and returns an {@see Intent}.
 *
 * The image is sent inline as a base64 data URL — Telegram's CDN URLs embed
 * the bot token, so we never hand them to OpenAI directly.
 *
 * The same rules as the text classifier apply: low confidence → KIND_UNKNOWN,
 * never invent amounts, default currency to the company's default.
 */
final class OpenAiReceiptVision implements ReceiptVision
{
    private const CONFIDENCE_THRESHOLD = 0.55;

    public function __construct(
        private readonly ClientContract $openai,
        private readonly BudgetGuard $budget,
        private readonly string $model,
        private readonly int $maxBytes,
    ) {}

    public function extract(Company $company, string $filePath, ?string $caption = null, string $locale = 'uz'): Intent
    {
        if (! is_file($filePath) || ! is_readable($filePath)) {
            throw IntentClassificationFailed::provider("photo not readable: {$filePath}");
        }

        $size = filesize($filePath);
        if ($size === false || $size > $this->maxBytes) {
            throw IntentClassificationFailed::provider("photo too large: {$size} bytes (max {$this->maxBytes})");
        }

        $this->budget->assertHasBudget($company);

        $bytes = file_get_contents($filePath);
        if ($bytes === false) {
            throw IntentClassificationFailed::provider("could not read photo bytes: {$filePath}");
        }

        $mime = $this->detectMime($filePath);
        $dataUrl = 'data:'.$mime.';base64,'.base64_encode($bytes);
        $today = CarbonImmutable::now($company->timezone ?: 'UTC')->toDateString();

        $userContent = [
            ['type' => 'text', 'text' => $caption ?? 'Receipt photo. Extract the transaction.'],
            ['type' => 'image_url', 'image_url' => ['url' => $dataUrl]],
        ];

        try {
            $response = $this->openai->chat()->create([
                'model' => $this->model,
                'temperature' => 0.1,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => $this->systemPrompt($company->default_currency, $today, $locale)],
                    ['role' => 'user', 'content' => $userContent],
                ],
            ]);
        } catch (ErrorException $e) {
            throw IntentClassificationFailed::provider($e->getMessage(), $e);
        } catch (TransporterException $e) {
            throw IntentClassificationFailed::provider("transport: {$e->getMessage()}", $e);
        } catch (Throwable $e) {
            throw IntentClassificationFailed::provider("unexpected: {$e->getMessage()}", $e);
        }

        $usage = $response->usage;
        $this->budget->recordChatUsage(
            $company,
            $usage->promptTokens ?? 0,
            $usage->completionTokens ?? 0,
        );

        $raw = $response->choices[0]->message->content ?? '';
        if ($raw === '') {
            throw IntentClassificationFailed::malformedJson('(empty vision response)');
        }

        try {
            /** @var array<string, mixed> $payload */
            $payload = json_decode($raw, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            Log::warning('Receipt vision returned non-JSON', ['raw' => $raw]);
            throw IntentClassificationFailed::malformedJson($raw);
        }

        return $this->hydrate($payload, $caption ?? '', $company->default_currency);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function hydrate(array $payload, string $sourceText, string $defaultCurrency): Intent
    {
        $confidence = max(0.0, min(1.0, (float) ($payload['confidence'] ?? 0.0)));
        $clarification = isset($payload['clarification']) && is_string($payload['clarification']) && $payload['clarification'] !== ''
            ? (string) $payload['clarification']
            : null;

        $type = is_string($payload['type'] ?? null) ? (string) $payload['type'] : null;
        if ($type !== Intent::TYPE_INCOME && $type !== Intent::TYPE_EXPENSE) {
            $type = Intent::TYPE_EXPENSE;  // receipts are almost always expenses
        }

        $amountMajor = $this->readNumeric($payload['amount_major'] ?? null);
        $amountMinor = $amountMajor !== null ? (int) round($amountMajor * 100) : null;

        $currencyRaw = is_string($payload['currency'] ?? null) ? strtoupper((string) $payload['currency']) : null;
        $currency = $currencyRaw !== null && preg_match('/^[A-Z]{3}$/', $currencyRaw) === 1
            ? $currencyRaw
            : $defaultCurrency;

        $categoryHint = isset($payload['category_hint']) && is_string($payload['category_hint']) && $payload['category_hint'] !== ''
            ? (string) $payload['category_hint']
            : null;
        $note = isset($payload['note']) && is_string($payload['note']) && $payload['note'] !== ''
            ? (string) $payload['note']
            : null;
        $occurredOn = $this->parseDate($payload['occurred_on'] ?? null);

        $missingEssentials = $amountMinor === null || $amountMinor <= 0;
        if ($missingEssentials || $confidence < self::CONFIDENCE_THRESHOLD) {
            return new Intent(
                kind: Intent::KIND_UNKNOWN,
                confidence: $confidence,
                text: $sourceText,
                type: $type,
                amountMinor: $amountMinor,
                currency: $currency,
                categoryHint: $categoryHint,
                note: $note,
                occurredOn: $occurredOn,
                clarification: $clarification,
            );
        }

        return new Intent(
            kind: Intent::KIND_TRANSACTION_CREATE,
            confidence: $confidence,
            text: $sourceText,
            type: $type,
            amountMinor: $amountMinor,
            currency: $currency,
            categoryHint: $categoryHint,
            note: $note,
            occurredOn: $occurredOn,
            clarification: $clarification,
        );
    }

    private function readNumeric(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        if (is_string($value) && $value !== '') {
            $clean = (string) preg_replace('/[\s\x{00A0}\x{202F}]/u', '', $value);
            $clean = str_replace(',', '.', $clean);

            return is_numeric($clean) ? (float) $clean : null;
        }

        return null;
    }

    private function parseDate(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (Throwable) {
            return null;
        }
    }

    private function detectMime(string $filePath): string
    {
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        return match ($extension) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            default => 'image/jpeg',
        };
    }

    private function systemPrompt(string $defaultCurrency, string $today, string $locale): string
    {
        $localeLabel = match ($locale) {
            'ru' => 'Russian',
            'en' => 'English',
            default => 'Uzbek (Latin script)',
        };

        return <<<PROMPT
You read photos of payment receipts from small businesses in Uzbekistan.
Output ONLY a JSON object that strictly matches this schema:

{
  "type": "income" | "expense",       // receipts are almost always "expense"
  "amount_major": number,             // total paid, in major units of the currency
  "currency": "UZS" | "USD" | "RUB" | "EUR" | ...,  // ISO-4217. Default {$defaultCurrency} if not visible.
  "category_hint": string | null,     // short English label e.g. "groceries", "fuel", "restaurant"
  "note": string | null,              // vendor / brief memo
  "occurred_on": string | null,       // YYYY-MM-DD; today is {$today}
  "confidence": 0..1,
  "clarification": string | null      // a short {$localeLabel} question if unsure
}

Rules:
- Pick the FINAL total (after tax / discount), not subtotals or item lines.
- Never invent: if the photo is blurry or partial, set confidence below 0.55
  and write a {$localeLabel} clarification question.
- No prose, no markdown fences. JSON only.
PROMPT;
    }
}
