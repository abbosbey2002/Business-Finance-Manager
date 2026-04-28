<?php

declare(strict_types=1);

namespace Modules\Ai\Services\AnswerGenerator;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use JsonException;
use Modules\Ai\DTOs\Answer;
use Modules\Ai\Exceptions\AnswerGenerationFailed;
use Modules\Ai\Services\Contracts\AnswerGenerator;
use Modules\Ai\Support\BudgetGuard;
use Modules\Ai\Tools\ToolRegistry;
use Modules\Company\Models\Company;
use OpenAI\Contracts\ClientContract;
use OpenAI\Exceptions\ErrorException;
use OpenAI\Exceptions\TransporterException;
use OpenAI\Responses\Chat\CreateResponse;
use OpenAI\Responses\Chat\CreateResponseToolCall;
use Throwable;

/**
 * Tool-calling Q&A.
 *
 * Loop:
 *   1. Send the user question + the registered tool schemas to OpenAI.
 *   2. If the model responds with `tool_calls`, run each tool, append the
 *      results back as `role: tool` messages, and recurse — up to
 *      `ai.max_tool_rounds` rounds.
 *   3. Otherwise the model has produced its final natural-language reply.
 *
 * Hard rule: any number in the final reply must be backed by a tool result
 * recorded in {@see Answer::$toolCalls}. We do not police this in code (the
 * model is the producer of the prose) but the system prompt makes it explicit
 * and tests assert that tool_calls is non-empty for numeric questions.
 */
final class OpenAiAnswerGenerator implements AnswerGenerator
{
    public function __construct(
        private readonly ClientContract $openai,
        private readonly BudgetGuard $budget,
        private readonly ToolRegistry $tools,
        private readonly string $model,
        private readonly int $maxRounds,
    ) {}

    public function answer(Company $company, string $question, string $locale = 'uz'): Answer
    {
        $this->budget->assertHasBudget($company);

        /** @var list<array<string, mixed>> $messages */
        $messages = [
            ['role' => 'system', 'content' => $this->systemPrompt($locale, $company)],
            ['role' => 'user', 'content' => $question],
        ];

        /** @var list<array{name: string, arguments: array<string, mixed>, result: array<string, mixed>}> $toolCalls */
        $toolCalls = [];
        $promptTokensTotal = 0;
        $completionTokensTotal = 0;

        $toolSchema = $this->tools->toOpenAiSchema();

        for ($round = 1; $round <= $this->maxRounds; $round++) {
            /** @var list<array<string, mixed>> $toolSchemaList */
            $toolSchemaList = array_values($toolSchema);
            $response = $this->callOpenAi($messages, $toolSchemaList);

            $usage = $response->usage;
            $promptTokens = $usage->promptTokens ?? 0;
            $completionTokens = $usage->completionTokens ?? 0;
            $promptTokensTotal += $promptTokens;
            $completionTokensTotal += $completionTokens;
            $this->budget->recordChatUsage($company, $promptTokens, $completionTokens);

            $choice = $response->choices[0] ?? null;
            if ($choice === null) {
                throw AnswerGenerationFailed::provider('no choices returned');
            }

            $message = $choice->message;
            $modelToolCalls = $message->toolCalls;

            if ($modelToolCalls === []) {
                $text = trim((string) ($message->content ?? ''));

                return new Answer(
                    text: $text,
                    toolCalls: $toolCalls,
                    promptTokens: $promptTokensTotal,
                    completionTokens: $completionTokensTotal,
                );
            }

            // Re-feed the assistant message that requested the tools so the next
            // turn matches OpenAI's expected message ordering.
            $messages[] = [
                'role' => 'assistant',
                'content' => $message->content,
                'tool_calls' => array_map(
                    static fn (CreateResponseToolCall $call): array => [
                        'id' => $call->id,
                        'type' => $call->type,
                        'function' => [
                            'name' => $call->function->name,
                            'arguments' => $call->function->arguments,
                        ],
                    ],
                    $modelToolCalls,
                ),
            ];

            foreach ($modelToolCalls as $call) {
                [$result, $args] = $this->runTool($company, $call);

                $toolCalls[] = [
                    'name' => $call->function->name,
                    'arguments' => $args,
                    'result' => $result,
                ];

                try {
                    $serialised = json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                } catch (JsonException $e) {
                    throw AnswerGenerationFailed::provider("could not encode tool result: {$e->getMessage()}", $e);
                }

                $messages[] = [
                    'role' => 'tool',
                    'tool_call_id' => $call->id,
                    'content' => $serialised,
                ];
            }
        }

        throw AnswerGenerationFailed::toolLoopExceeded($this->maxRounds);
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, mixed>} result, arguments
     */
    private function runTool(Company $company, CreateResponseToolCall $call): array
    {
        $tool = $this->tools->get($call->function->name);

        if ($tool === null) {
            throw AnswerGenerationFailed::unknownTool($call->function->name);
        }

        try {
            /** @var array<string, mixed>|null $args */
            $args = json_decode($call->function->arguments, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            $args = null;
        }

        if (! is_array($args)) {
            $args = [];
        }

        try {
            $result = $tool->execute($company, $args);
        } catch (Throwable $e) {
            Log::warning('Tool execution failed', [
                'tool' => $call->function->name,
                'args' => $args,
                'error' => $e->getMessage(),
            ]);

            $result = [
                'error' => $e->getMessage(),
            ];
        }

        return [$result, $args];
    }

    /**
     * @param  list<array<string, mixed>>  $messages
     * @param  list<array<string, mixed>>  $tools
     */
    private function callOpenAi(array $messages, array $tools): CreateResponse
    {
        try {
            return $this->openai->chat()->create([
                'model' => $this->model,
                'temperature' => 0.2,
                'messages' => $messages,
                'tools' => $tools,
                'tool_choice' => 'auto',
            ]);
        } catch (ErrorException $e) {
            throw AnswerGenerationFailed::provider($e->getMessage(), $e);
        } catch (TransporterException $e) {
            throw AnswerGenerationFailed::provider("transport: {$e->getMessage()}", $e);
        } catch (Throwable $e) {
            throw AnswerGenerationFailed::provider("unexpected: {$e->getMessage()}", $e);
        }
    }

    private function systemPrompt(string $locale, Company $company): string
    {
        $localeLabel = match ($locale) {
            'ru' => 'Russian',
            'en' => 'English',
            default => 'Uzbek (Latin script)',
        };

        $today = CarbonImmutable::now($company->timezone ?: 'UTC')->toDateString();

        return <<<PROMPT
You are the finance assistant for "{$company->name}", a small business in
Uzbekistan. The user writes in {$localeLabel}. Answer in the same language,
short and direct — one or two sentences for a single number, a tight list when
asked for a breakdown.

Hard rules:
1. NEVER invent numbers. Every figure in your reply must come from a tool call.
   If the tools don't have what you need, say so honestly in {$localeLabel}.
2. Use `get_total` for "how much" questions. Use `breakdown_by_category` for
   "where did the money go". Use `compare_periods` for trend questions
   ("better/worse than last month?"). Use `list_transactions` to surface
   specific entries — never to compute sums.
3. Format money with thousand separators and the company's currency
   ({$company->default_currency}). When the tool returns `formatted`, prefer it.
4. Today is {$today} in the company timezone ({$company->timezone}). Map
   relative dates accordingly.
5. Do NOT mention the tool names or that tools were used. Just answer.
PROMPT;
    }
}
