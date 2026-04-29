<?php

declare(strict_types=1);

namespace Modules\Forecast\Services\Contracts;

use Modules\Company\Models\Company;
use Modules\Forecast\DTOs\Recurrence;

interface RecurringDetector
{
    /**
     * Inspect the company's transactions in the configured lookback window
     * and return a list of detected recurrence streams.
     *
     * @return list<Recurrence>
     */
    public function detect(Company $company, int $lookbackDays): array;
}
