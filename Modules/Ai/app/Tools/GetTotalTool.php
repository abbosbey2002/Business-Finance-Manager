<?php

declare(strict_types=1);

namespace Modules\Ai\Tools;

use Modules\Ai\Support\PeriodResolver;
use Modules\Analytics\Services\Contracts\AnalyticsService;
use Modules\Company\Models\Company;

/**
 * Sum of income or expense over a period.
 *
 * Maps to {@see AnalyticsService::totalsForPeriod()}.
 */
final class GetTotalTool implements Tool
{
    public function __construct(private readonly AnalyticsService $analytics) {}

    public function name(): string
    {
        return 'get_total';
    }

    public function description(): string
    {
        return 'Return the total income or total expense for the company over a period. '
            .'Use this for questions like "how much did we spend this month?" or '
            .'"what is our income for last quarter?".';
    }

    public function parametersSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'type' => [
                    'type' => 'string',
                    'enum' => ['income', 'expense'],
                    'description' => 'income for money received, expense for money paid out',
                ],
                'period' => [
                    'type' => 'string',
                    'enum' => PeriodResolver::ALLOWED,
                    'description' => 'Named period; use "custom" together with from/to for arbitrary ranges.',
                ],
                'from' => ['type' => 'string', 'description' => 'YYYY-MM-DD; required only for period=custom'],
                'to' => ['type' => 'string', 'description' => 'YYYY-MM-DD; required only for period=custom'],
            ],
            'required' => ['type', 'period'],
            'additionalProperties' => false,
        ];
    }

    public function execute(Company $company, array $args): array
    {
        $type = is_string($args['type'] ?? null) ? (string) $args['type'] : 'expense';
        $period = PeriodResolver::fromArgs($args, $company->timezone);

        $total = $this->analytics->totalsForPeriod($company, $type, $period);

        return [
            'type' => $type,
            'period' => [
                'from' => $period->fromDate(),
                'to' => $period->toDate(),
                'label' => is_string($args['period'] ?? null) ? (string) $args['period'] : 'this_month',
            ],
            'total_minor' => $total->minor,
            'currency' => $total->currency,
            'formatted' => $total->format(),
        ];
    }
}
