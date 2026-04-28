<?php

declare(strict_types=1);

namespace Modules\Ai\DTOs;

/**
 * Result of a tool-calling Q&A round.
 *
 * `text` is the human-facing reply already localised. `toolCalls` records every
 * tool the model invoked along with the arguments — useful for the dashboard to
 * render "answered using these queries" and for tests to assert the model went
 * through tools rather than inventing numbers.
 */
final readonly class Answer
{
    /**
     * @param  list<array{name: string, arguments: array<string, mixed>, result: array<string, mixed>}>  $toolCalls
     */
    public function __construct(
        public string $text,
        public array $toolCalls = [],
        public ?int $promptTokens = null,
        public ?int $completionTokens = null,
    ) {}
}
