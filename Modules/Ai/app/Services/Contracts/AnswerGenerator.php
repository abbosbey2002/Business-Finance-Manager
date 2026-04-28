<?php

declare(strict_types=1);

namespace Modules\Ai\Services\Contracts;

use Modules\Ai\DTOs\Answer;
use Modules\Company\Models\Company;

interface AnswerGenerator
{
    /**
     * Answer a free-form natural-language question about company finances.
     *
     * Implementations MUST follow the tool-calling contract:
     *  - the LLM may not return numbers in its final answer that did not come
     *    from a tool call result (ADR-0008)
     *  - every numeric claim is backed by a tool call recorded in Answer::toolCalls
     *
     * @param  string  $locale  uz | ru | en — language of the reply.
     */
    public function answer(Company $company, string $question, string $locale = 'uz'): Answer;
}
