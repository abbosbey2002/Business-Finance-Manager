<?php

declare(strict_types=1);

namespace Modules\Ai\Tools;

use Modules\Company\Models\Company;
use Modules\Forecast\Models\ForecastThreshold;
use Modules\Forecast\Services\Contracts\ForecastService;

/**
 * Cash-flow outlook over an arbitrary horizon.
 *
 * Maps to {@see ForecastService::project()}. Returns enough structured data
 * for the LLM to answer questions like "what will my balance be in 30 days?",
 * "when will I run out?", "is my projection improving or worsening?".
 *
 * The tool uses the company's configured threshold when one exists; otherwise
 * the system default. It NEVER mutates the threshold.
 */
final class ForecastOutlookTool implements Tool
{
    public function __construct(private readonly ForecastService $forecasts) {}

    public function name(): string
    {
        return 'forecast_outlook';
    }

    public function description(): string
    {
        return 'Project the company cash-flow forward and return key points: '
            .'current balance, balance at end of horizon, lowest projected day, '
            .'and the detected recurring streams. Use this for "what will my '
            .'balance be in 30 days?", "when will I run out of cash?", or '
            .'"do I have enough until next payday?".';
    }

    public function parametersSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'horizon_days' => [
                    'type' => 'integer',
                    'minimum' => 7,
                    'maximum' => 180,
                    'description' => 'How many days ahead to project. Defaults to the company setting (usually 30).',
                ],
            ],
            'required' => [],
            'additionalProperties' => false,
        ];
    }

    public function execute(Company $company, array $args): array
    {
        $threshold = ForecastThreshold::query()
            ->where('company_id', $company->id)
            ->first();

        $defaultHorizon = $threshold !== null
            ? $threshold->horizon_days
            : (int) config('forecast.horizon_days', 30);

        $horizon = is_int($args['horizon_days'] ?? null)
            ? max(7, min(180, (int) $args['horizon_days']))
            : $defaultHorizon;

        $minBalance = $threshold !== null
            ? $threshold->min_balance_minor
            : (int) config('forecast.default_min_balance_minor', 0);

        $forecast = $this->forecasts->project($company, $horizon, $minBalance);

        $lowest = null;
        foreach ($forecast->points as $point) {
            if ($lowest === null || $point->expectedMinor < $lowest['balance_minor']) {
                $lowest = [
                    'date' => $point->date->toDateString(),
                    'balance_minor' => $point->expectedMinor,
                ];
            }
        }

        $endpoint = $forecast->points !== [] ? $forecast->points[count($forecast->points) - 1] : null;

        return [
            'horizon_days' => $forecast->horizonDays,
            'currency' => $forecast->currency,
            'starting_balance_minor' => $forecast->startingBalanceMinor,
            'end_balance_minor' => $endpoint?->expectedMinor,
            'lowest_point' => $lowest,
            'threshold_minor' => $minBalance,
            'breach' => $forecast->breach !== null
                ? [
                    'date' => $forecast->breach->date->toDateString(),
                    'balance_minor' => $forecast->breach->expectedMinor,
                ]
                : null,
            'recurrences' => array_map(static fn ($r): array => [
                'category_name' => $r->categoryName,
                'type' => $r->type,
                'amount_minor' => $r->amountMinor,
                'period_days' => $r->periodDays,
                'next_due' => $r->nextDueOn->toDateString(),
                'confidence' => $r->confidence,
            ], $forecast->recurrences),
        ];
    }
}
