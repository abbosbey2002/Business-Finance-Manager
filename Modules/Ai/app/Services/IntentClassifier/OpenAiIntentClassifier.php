<?php

declare(strict_types=1);

namespace Modules\Ai\Services\IntentClassifier;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use JsonException;
use Modules\Ai\DTOs\Intent;
use Modules\Ai\Exceptions\IntentClassificationFailed;
use Modules\Ai\Services\Contracts\IntentClassifier;
use Modules\Ai\Support\BudgetGuard;
use Modules\Company\Models\Company;
use OpenAI\Contracts\ClientContract;
use OpenAI\Exceptions\ErrorException;
use OpenAI\Exceptions\TransporterException;
use Throwable;

/**
 * Maps free-form user text to a structured {@see Intent}.
 *
 * Design notes:
 *  - JSON-mode request to gpt-4o-mini, low temperature, single round.
 *  - Prompt is locale-aware (uz/ru/en); few-shot examples are inlined.
 *  - The model returns the *amount the user said* in major units; we convert to
 *    minor here to keep the DTO uniform with the rest of the system. We never
 *    let the model decide a currency it wasn't given — the company's default
 *    currency wins on silence.
 *  - On low confidence (`< 0.55`) we down-grade to `KIND_UNKNOWN` even if the
 *    model emitted a structured transaction. The bot will then ask the user to
 *    confirm.
 */
final class OpenAiIntentClassifier implements IntentClassifier
{
    private const CONFIDENCE_THRESHOLD = 0.55;

    public function __construct(
        private readonly ClientContract $openai,
        private readonly BudgetGuard $budget,
        private readonly string $model,
    ) {}

    public function classify(Company $company, string $text, string $locale = 'uz'): Intent
    {
        $this->budget->assertHasBudget($company);

        $today = CarbonImmutable::now($company->timezone ?: 'UTC')->toDateString();

        try {
            $response = $this->openai->chat()->create([
                'model' => $this->model,
                'temperature' => 0.1,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => $this->systemPrompt($locale, $company->default_currency, $today)],
                    ['role' => 'user', 'content' => $text],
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
            throw IntentClassificationFailed::malformedJson('(empty)');
        }

        try {
            /** @var array<string, mixed> $payload */
            $payload = json_decode($raw, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            Log::warning('Intent classifier returned non-JSON', ['raw' => $raw]);
            throw IntentClassificationFailed::malformedJson($raw);
        }

        return $this->hydrate($payload, $text, $company->default_currency);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function hydrate(array $payload, string $text, string $companyDefaultCurrency): Intent
    {
        $kind = is_string($payload['kind'] ?? null) ? (string) $payload['kind'] : Intent::KIND_UNKNOWN;
        $kind = in_array($kind, [Intent::KIND_TRANSACTION_CREATE, Intent::KIND_QUERY, Intent::KIND_UNKNOWN], true)
            ? $kind
            : Intent::KIND_UNKNOWN;

        $confidence = (float) ($payload['confidence'] ?? 0.0);
        $confidence = max(0.0, min(1.0, $confidence));

        $clarification = isset($payload['clarification']) && is_string($payload['clarification']) && $payload['clarification'] !== ''
            ? (string) $payload['clarification']
            : null;

        if ($kind === Intent::KIND_QUERY) {
            return new Intent(
                kind: Intent::KIND_QUERY,
                confidence: $confidence,
                text: $text,
                clarification: $clarification,
            );
        }

        if ($kind !== Intent::KIND_TRANSACTION_CREATE) {
            return new Intent(
                kind: Intent::KIND_UNKNOWN,
                confidence: $confidence,
                text: $text,
                clarification: $clarification,
            );
        }

        $tx = is_array($payload['transaction'] ?? null) ? $payload['transaction'] : [];

        $type = is_string($tx['type'] ?? null) ? (string) $tx['type'] : null;
        if ($type !== Intent::TYPE_INCOME && $type !== Intent::TYPE_EXPENSE) {
            $type = null;
        }

        $amountMajor = $this->readNumeric($tx['amount_major'] ?? null);
        $amountMinor = $amountMajor !== null ? (int) round($amountMajor * 100) : null;

        $currencyRaw = is_string($tx['currency'] ?? null) ? strtoupper((string) $tx['currency']) : null;
        $currency = $currencyRaw !== null && preg_match('/^[A-Z]{3}$/', $currencyRaw) === 1
            ? $currencyRaw
            : $companyDefaultCurrency;

        $categoryHint = isset($tx['category_hint']) && is_string($tx['category_hint']) && $tx['category_hint'] !== ''
            ? (string) $tx['category_hint']
            : null;

        $note = isset($tx['note']) && is_string($tx['note']) && $tx['note'] !== ''
            ? (string) $tx['note']
            : null;

        $occurredOn = $this->parseDate($tx['occurred_on'] ?? null);

        // If the model gave us a transaction but missed the essentials, route to
        // unknown so the bot can ask. This is the "never silently save" rule.
        $missingEssentials = $type === null || $amountMinor === null || $amountMinor <= 0;
        if ($missingEssentials || $confidence < self::CONFIDENCE_THRESHOLD) {
            return new Intent(
                kind: Intent::KIND_UNKNOWN,
                confidence: $confidence,
                text: $text,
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
            text: $text,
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

    private function systemPrompt(string $locale, string $defaultCurrency, string $today): string
    {
        $localeLabel = match ($locale) {
            'ru' => 'Russian',
            'en' => 'English',
            default => 'Uzbek (Latin script)',
        };

        return <<<PROMPT
You are an intent classifier for a small-business finance assistant in Uzbekistan.
The user writes in {$localeLabel}. Your job is to read one user message and emit
ONLY a JSON object that strictly follows this schema:

{
  "kind": "transaction_create" | "query" | "unknown",
  "confidence": 0..1,
  "transaction": null | {
    "type": "income" | "expense",
    "amount_major": number,         // amount the user said, in MAJOR units (so'm, dollars). Never invent.
    "currency": "UZS" | "USD" | "RUB" | "EUR" | ...,  // ISO-4217. Default {$defaultCurrency} if user didn't say.
    "category_hint": string | null, // e.g. "rent", "salary", "fuel" — short label, in English
    "note": string | null,          // a short memo from the message; null if there isn't one
    "occurred_on": string | null    // YYYY-MM-DD if user gave a date; null otherwise. Today is {$today}.
  },
  "clarification": string | null    // a SHORT question to ask the user when something is missing or ambiguous
}

Rules:
- "transaction_create" means the user is reporting an income or expense (e.g.
  "ijara to'ladim 5 mln", "kassaga 200000 keldi", "продал товар на 1 млн").
- "query" means the user asks about company finances ("bu oy qancha sarfladik?",
  "сколько потратили в этом месяце?", "what's our biggest expense?").
- Do NOT invent amounts, dates, or currencies. If the user did not give an
  amount, set kind="unknown", set transaction=null, and write a short
  clarification asking for the missing piece in {$localeLabel}.
- Be tolerant of "5 mln", "5000000", "5 ming", "5,000.50" — convert to the
  major-unit number (5000000, 5000, 5000.50).
- Words like "sotib oldim", "to'ladim", "harajat", "потратил" → expense.
  Words like "keldi", "tushdi", "sotdim", "поступило" → income.
- Output MUST be valid JSON. No prose, no markdown fences.
PROMPT;
    }
}
