<?php

declare(strict_types=1);

namespace Modules\Ai\Tools;

use Modules\Ai\Support\PeriodResolver;
use Modules\Analytics\Services\Contracts\AnalyticsService;
use Modules\Company\Models\Company;

/**
 * Period-over-period comparison.
 *
 * Maps to {@see AnalyticsService::comparePeriodOverPeriod()}.
 */
final class ComparePeriodsTool implements Tool
{
    public function __construct(private readonly AnalyticsService $analytics) {}

    public function name(): string
    {
        return 'compare_periods';
    }

    public function description(): string
    {
        return 'Compare a period to the immediately preceding period of equal '
            .'length. Use this for "is this month better than last month?", '
            .'"how did expenses change vs previous quarter?".';
    }

    public function parametersSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'type' => ['type' => 'string', 'enum' => ['income', 'expense']],
                'period' => [
                    'type' => 'string',
                    'enum' => PeriodResolver::ALLOWED,
                    'description' => 'The current/recent period. The previous, equal-length period is computed automatically.',
                ],
                'from' => ['type' => 'string', 'description' => 'YYYY-MM-DD; only for period=custom'],
                'to' => ['type' => 'string', 'description' => 'YYYY-MM-DD; only for period=custom'],
            ],
            'required' => ['type', 'period'],
            'additionalProperties' => false,
        ];
    }

    public function execute(Company $company, array $args): array
    {
        $type = is_string($args['type'] ?? null) ? (string) $args['type'] : 'expense';
        $current = PeriodResolver::fromArgs($args, $company->timezone);
        $previous = $current->previous();

        $result = $this->analytics->comparePeriodOverPeriod($company, $type, $current, $previous);

        return [
            'type' => $type,
            'current' => [
                'from' => $current->fromDate(),
                'to' => $current->toDate(),
                'total_minor' => $result['current']->minor,
                'currency' => $result['current']->currency,
            ],
            'previous' => [
                'from' => $previous->fromDate(),
                'to' => $previous->toDate(),
                'total_minor' => $result['previous']->minor,
                'currency' => $result['previous']->currency,
            ],
            'delta_minor' => $result['delta_minor'],
            'delta_pct' => $result['delta_pct'],
        ];
    }
}
