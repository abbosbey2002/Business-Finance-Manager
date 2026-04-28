<?php

declare(strict_types=1);

namespace Modules\Ai\Exceptions;

use Modules\Company\Models\Company;

final class BudgetExceeded extends AiException
{
    public static function forCompany(Company $company, int $spentCents, int $capCents): self
    {
        return new self(sprintf(
            'OpenAI daily budget exceeded for company %d: spent %d¢ of %d¢ cap.',
            $company->id,
            $spentCents,
            $capCents,
        ));
    }
}
