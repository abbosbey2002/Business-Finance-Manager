<?php

declare(strict_types=1);

namespace Modules\Ai\Tools;

use Modules\Company\Models\Company;

/**
 * Contract every tool-callable function must implement.
 *
 * The shape mirrors OpenAI's "function" tool: a name, a model-facing
 * description, a JSON-schema for arguments, and an `execute()` that runs the
 * deterministic SQL behind it. Numbers in the LLM's reply must come from
 * `execute()` results — never from the model's reasoning (ADR-0008).
 */
interface Tool
{
    public function name(): string;

    public function description(): string;

    /**
     * JSON schema for the function arguments. Returned verbatim to OpenAI.
     *
     * @return array<string, mixed>
     */
    public function parametersSchema(): array;

    /**
     * Execute the tool and return a JSON-serialisable payload. The payload is
     * fed back to the model as a `tool` message and is also recorded in the
     * Answer for auditability.
     *
     * @param  array<string, mixed>  $args  Already parsed from the model's JSON arguments.
     * @return array<string, mixed>
     */
    public function execute(Company $company, array $args): array;
}
