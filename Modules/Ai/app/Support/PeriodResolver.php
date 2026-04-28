<?php

declare(strict_types=1);

namespace Modules\Ai\Support;

use App\Support\Data\DatePeriod;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use Throwable;

/**
 * Resolves a tool-call period argument to a concrete {@see DatePeriod}.
 *
 * Single source of truth for "this_month", "last_30_days", etc. — every tool
 * uses this so the LLM does not negotiate dates with itself.
 */
final class PeriodResolver
{
    public const ALLOWED = [
        'today',
        'yesterday',
        'this_week',
        'last_week',
        'this_month',
        'last_month',
        'this_quarter',
        'this_year',
        'last_30_days',
        'last_90_days',
        'custom',
    ];

    /**
     * @param  array<string, mixed>  $args
     */
    public static function fromArgs(array $args, ?string $timezone = null): DatePeriod
    {
        $now = CarbonImmutable::now($timezone ?: 'UTC');

        $period = is_string($args['period'] ?? null) ? (string) $args['period'] : 'this_month';

        if ($period === 'custom') {
            return self::custom($args, $now);
        }

        return match ($period) {
            'today' => DatePeriod::of($now->startOfDay(), $now->endOfDay()),
            'yesterday' => DatePeriod::of(
                $now->subDay()->startOfDay(),
                $now->subDay()->endOfDay(),
            ),
            'this_week' => DatePeriod::thisWeek($now),
            'last_week' => DatePeriod::of(
                $now->subWeek()->startOfWeek()->startOfDay(),
                $now->subWeek()->endOfWeek()->endOfDay(),
            ),
            'this_month' => DatePeriod::thisMonth($now),
            'last_month' => DatePeriod::lastMonth($now),
            'this_quarter' => DatePeriod::thisQuarter($now),
            'this_year' => DatePeriod::thisYear($now),
            'last_30_days' => DatePeriod::of(
                $now->subDays(29)->startOfDay(),
                $now->endOfDay(),
            ),
            'last_90_days' => DatePeriod::of(
                $now->subDays(89)->startOfDay(),
                $now->endOfDay(),
            ),
            default => DatePeriod::thisMonth($now),
        };
    }

    /**
     * @param  array<string, mixed>  $args
     */
    private static function custom(array $args, CarbonImmutable $now): DatePeriod
    {
        $from = is_string($args['from'] ?? null) ? (string) $args['from'] : null;
        $to = is_string($args['to'] ?? null) ? (string) $args['to'] : null;

        if ($from === null || $to === null) {
            throw new InvalidArgumentException('period=custom requires both "from" and "to" (YYYY-MM-DD).');
        }

        try {
            $fromDate = CarbonImmutable::parse($from, $now->timezone)->startOfDay();
            $toDate = CarbonImmutable::parse($to, $now->timezone)->endOfDay();
        } catch (Throwable $e) {
            throw new InvalidArgumentException('Invalid date in period=custom: '.$e->getMessage());
        }

        if ($fromDate->greaterThan($toDate)) {
            throw new InvalidArgumentException('"from" must not be after "to".');
        }

        return new DatePeriod($fromDate, $toDate);
    }
}
