<?php

declare(strict_types=1);

namespace Modules\Ai\Services\Contracts;

use Modules\Ai\DTOs\Intent;
use Modules\Company\Models\Company;

interface IntentClassifier
{
    /**
     * Classify a free-form user message and extract structured slots.
     *
     * Implementations must:
     *  - charge the per-company budget via BudgetGuard
     *  - return an Intent with `kind=KIND_UNKNOWN` rather than throw on low confidence
     *  - never invent amounts: if the user did not provide one, leave `amountMinor` null
     *  - throw \Modules\Ai\Exceptions\IntentClassificationFailed only on provider errors
     *
     * @param  string  $locale  uz | ru | en — used for the system prompt.
     */
    public function classify(Company $company, string $text, string $locale = 'uz'): Intent;
}
