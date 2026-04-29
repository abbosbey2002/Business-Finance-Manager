<?php

declare(strict_types=1);

namespace Modules\Ai\Tools;

use Illuminate\Contracts\Container\Container;
use Modules\Ai\Services\AnswerGenerator\OpenAiAnswerGenerator;
use Modules\Analytics\Services\Contracts\AnalyticsService;
use Modules\Forecast\Services\Contracts\ForecastService;
use Modules\Transaction\Services\Contracts\TransactionService;

/**
 * Lookup table for the {@see Tool} instances available to {@see OpenAiAnswerGenerator}.
 *
 * Kept separate from the service provider so tests can build a registry with a
 * mocked AnalyticsService / TransactionService without touching the container.
 */
final class ToolRegistry
{
    /**
     * @param  array<string, Tool>  $tools  keyed by tool name
     */
    public function __construct(private readonly array $tools) {}

    public static function default(Container $container): self
    {
        /** @var AnalyticsService $analytics */
        $analytics = $container->make(AnalyticsService::class);
        /** @var TransactionService $transactions */
        $transactions = $container->make(TransactionService::class);
        /** @var ForecastService $forecasts */
        $forecasts = $container->make(ForecastService::class);

        return self::fromList([
            new GetTotalTool($analytics),
            new BreakdownTool($analytics),
            new ComparePeriodsTool($analytics),
            new ListTransactionsTool($transactions),
            new ForecastOutlookTool($forecasts),
        ]);
    }

    /**
     * @param  iterable<Tool>  $tools
     */
    public static function fromList(iterable $tools): self
    {
        $map = [];
        foreach ($tools as $tool) {
            $map[$tool->name()] = $tool;
        }

        return new self($map);
    }

    public function get(string $name): ?Tool
    {
        return $this->tools[$name] ?? null;
    }

    /**
     * @return array<int, Tool>
     */
    public function all(): array
    {
        return array_values($this->tools);
    }

    /**
     * Format the registered tools as the array OpenAI's chat endpoint expects
     * under the `tools` parameter.
     *
     * @return array<int, array<string, mixed>>
     */
    public function toOpenAiSchema(): array
    {
        return array_map(static fn (Tool $tool): array => [
            'type' => 'function',
            'function' => [
                'name' => $tool->name(),
                'description' => $tool->description(),
                'parameters' => $tool->parametersSchema(),
            ],
        ], $this->all());
    }
}
