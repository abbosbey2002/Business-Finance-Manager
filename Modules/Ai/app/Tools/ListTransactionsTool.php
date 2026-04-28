<?php

declare(strict_types=1);

namespace Modules\Ai\Tools;

use Modules\Ai\Support\PeriodResolver;
use Modules\Company\Models\Company;
use Modules\Transaction\Models\Transaction;
use Modules\Transaction\Services\Contracts\TransactionService;

/**
 * Recent transactions matching a filter.
 *
 * Maps to {@see TransactionService::paginateForCompany()}. Returned rows are
 * trimmed to the fields the LLM needs to compose a reply — never raw models.
 */
final class ListTransactionsTool implements Tool
{
    private const DEFAULT_LIMIT = 10;

    private const MAX_LIMIT = 25;

    public function __construct(private readonly TransactionService $transactions) {}

    public function name(): string
    {
        return 'list_transactions';
    }

    public function description(): string
    {
        return 'List recent transactions matching optional filters (type, '
            .'category, search text, period). Use this when the user asks '
            .'"what did we spend on?" or wants to see specific entries — '
            .'NOT for sums.';
    }

    public function parametersSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'type' => ['type' => 'string', 'enum' => ['income', 'expense']],
                'period' => ['type' => 'string', 'enum' => PeriodResolver::ALLOWED],
                'from' => ['type' => 'string'],
                'to' => ['type' => 'string'],
                'category_id' => ['type' => 'integer', 'minimum' => 1],
                'search' => [
                    'type' => 'string',
                    'description' => 'Substring to search in transaction notes.',
                ],
                'limit' => [
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => self::MAX_LIMIT,
                ],
            ],
            'required' => [],
            'additionalProperties' => false,
        ];
    }

    public function execute(Company $company, array $args): array
    {
        $filters = [];

        if (isset($args['type']) && in_array($args['type'], ['income', 'expense'], true)) {
            $filters['type'] = (string) $args['type'];
        }

        if (isset($args['category_id']) && is_int($args['category_id'])) {
            $filters['category_id'] = (int) $args['category_id'];
        }

        if (isset($args['search']) && is_string($args['search']) && $args['search'] !== '') {
            $filters['search'] = (string) $args['search'];
        }

        if (isset($args['period']) && is_string($args['period'])) {
            $period = PeriodResolver::fromArgs($args, $company->timezone);
            $filters['range'] = 'custom';
            $filters['from'] = $period->fromDate();
            $filters['to'] = $period->toDate();
        }

        $limit = is_int($args['limit'] ?? null) ? (int) $args['limit'] : self::DEFAULT_LIMIT;
        $limit = max(1, min(self::MAX_LIMIT, $limit));

        $page = $this->transactions->paginateForCompany($company, $filters, $limit);

        $items = collect($page->items())
            ->map(static fn (Transaction $tx): array => [
                'id' => $tx->id,
                'type' => $tx->type,
                'amount_minor' => $tx->amount_minor,
                'currency' => $tx->currency,
                'category_id' => $tx->category_id,
                'occurred_on' => $tx->occurred_on->toDateString(),
                'note' => $tx->note,
            ])
            ->all();

        return [
            'count' => count($items),
            'total_in_filter' => $page->total(),
            'items' => $items,
        ];
    }
}
