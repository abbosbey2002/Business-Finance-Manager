<?php

declare(strict_types=1);

namespace Modules\Ai\Services\Contracts;

use Modules\Ai\DTOs\Intent;
use Modules\Company\Models\Company;

/**
 * Extracts a transaction Intent from a photographed receipt.
 *
 * Implementations must:
 *  - reject files larger than `ai.whisper_max_bytes` (re-using the same cap —
 *    voice and photos travel through the same pipeline)
 *  - charge BudgetGuard at chat-completion rates (vision counts as input
 *    tokens for billing purposes)
 *  - never invent numbers: if the receipt is illegible, return Intent with
 *    `kind=UNKNOWN` and a clarification question
 *
 * @param  string  $filePath  absolute path on local disk
 */
interface ReceiptVision
{
    public function extract(Company $company, string $filePath, ?string $caption = null, string $locale = 'uz'): Intent;
}
