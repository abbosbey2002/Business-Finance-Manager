<?php

declare(strict_types=1);

namespace Modules\Ai\Tools;

use Modules\Ai\Support\PeriodResolver;
use Modules\Analytics\Services\Contracts\AnalyticsService;
use Modules\Company\Models\Company;

/**
 * Per-category breakdown of income or expense.
 *
 * Maps to {@see AnalyticsService::breakdownByCategory()}.
 */
final class BreakdownTool implements Tool
{
    public function __construct(private readonly AnalyticsService $analytics) {}

    public function name(): string
    {
        return 'breakdown_by_category';
    }

    public function description(): string
    {
        return 'Break down totals per category over a period. Use this for '
            .'"what are our biggest expense categories?" or '
            .'"where did the money go this month?".';
    }

    public function parametersSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'type' => [
                    'type' => 'string',
                    'enum' => ['income', 'expense'],
                    'description' => 'Optional. Omit to include both income and expense rows.',
                ],
                'period' => [
                    'type' => 'string',
                    'enum' => PeriodResolver::ALLOWED,
                ],
                'from' => ['type' => 'string', 'description' => 'YYYY-MM-DD; only for period=custom'],
                'to' => ['type' => 'string', 'description' => 'YYYY-MM-DD; only for period=custom'],
                'limit' => [
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 50,
                    'description' => 'Cap on number of rows returned. Defaults to 10.',
                ],
            ],
            'required' => ['period'],
            'additionalProperties' => false,
        ];
    }

    public function execute(Company $company, array $args): array
    {
        $type = is_string($args['type'] ?? null) ? (string) $args['type'] : null;
        if ($type !== 'income' && $type !== 'expense') {
            $type = null;
        }

        $period = PeriodResolver::fromArgs($args, $company->timezone);
        $limit = is_int($args['limit'] ?? null) ? (int) $args['limit'] : 10;
        $limit = max(1, min(50, $limit));

        $rows = $this->analytics
            ->breakdownByCategory($company, $period, $type)
            ->take($limit)
            ->map(static fn (object $row): array => [
                'category_id' => $row->category_id,
                'category_name' => $row->category_name,
                'type' => $row->type,
                'total_minor' => $row->total_minor,
                'transaction_count' => $row->transaction_count,
            ])
            ->values()
            ->all();

        return [
            'type' => $type,
            'period' => [
                'from' => $period->fromDate(),
                'to' => $period->toDate(),
                'label' => is_string($args['period'] ?? null) ? (string) $args['period'] : 'this_month',
            ],
            'currency' => $company->default_currency,
            'rows' => $rows,
        ];
    }
}
