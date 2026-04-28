<?php

declare(strict_types=1);

namespace App\Support\Data;

use Carbon\CarbonImmutable;

/**
 * A closed date range [from, to] used for analytics queries.
 *
 * Both ends are inclusive. Time-of-day is normalized to start-of-day for `from`
 * and end-of-day for `to`, so the period "this month" covers from day 1 00:00:00
 * through last day 23:59:59 in the application timezone.
 */
final readonly class DatePeriod
{
    public function __construct(
        public CarbonImmutable $from,
        public CarbonImmutable $to,
    ) {}

    public static function of(CarbonImmutable $from, CarbonImmutable $to): self
    {
        return new self($from->startOfDay(), $to->endOfDay());
    }

    public static function today(?CarbonImmutable $now = null): self
    {
        $now ??= CarbonImmutable::now();

        return new self($now->startOfDay(), $now->endOfDay());
    }

    public static function thisWeek(?CarbonImmutable $now = null): self
    {
        $now ??= CarbonImmutable::now();

        return new self($now->startOfWeek()->startOfDay(), $now->endOfWeek()->endOfDay());
    }

    public static function thisMonth(?CarbonImmutable $now = null): self
    {
        $now ??= CarbonImmutable::now();

        return new self($now->startOfMonth()->startOfDay(), $now->endOfMonth()->endOfDay());
    }

    public static function lastMonth(?CarbonImmutable $now = null): self
    {
        $now ??= CarbonImmutable::now();
        $start = $now->subMonthNoOverflow()->startOfMonth();

        return new self($start->startOfDay(), $start->endOfMonth()->endOfDay());
    }

    public static function thisQuarter(?CarbonImmutable $now = null): self
    {
        $now ??= CarbonImmutable::now();

        return new self($now->startOfQuarter()->startOfDay(), $now->endOfQuarter()->endOfDay());
    }

    public static function thisYear(?CarbonImmutable $now = null): self
    {
        $now ??= CarbonImmutable::now();

        return new self($now->startOfYear()->startOfDay(), $now->endOfYear()->endOfDay());
    }

    /**
     * The period of equal length immediately before this one.
     */
    public function previous(): self
    {
        $lengthDays = $this->from->diffInDays($this->to->endOfDay()) + 1;
        $newTo = $this->from->subDay()->endOfDay();
        $newFrom = $newTo->subDays((int) $lengthDays - 1)->startOfDay();

        return new self($newFrom, $newTo);
    }

    /**
     * Format as date strings for SQL (YYYY-MM-DD).
     */
    public function fromDate(): string
    {
        return $this->from->toDateString();
    }

    public function toDate(): string
    {
        return $this->to->toDateString();
    }

    public function lengthInDays(): int
    {
        return (int) $this->from->diffInDays($this->to->endOfDay()) + 1;
    }
}
