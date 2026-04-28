<?php

declare(strict_types=1);

namespace Modules\Ai\Support;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository;
use Modules\Ai\Exceptions\BudgetExceeded;
use Modules\Company\Models\Company;

/**
 * Per-company OpenAI spend cap.
 *
 * Approach: every chat / whisper call records its estimated USD cents into a
 * Redis-backed cache key scoped by company + UTC date. Before each call we
 * consult the same key; if the cap is exceeded, we throw BudgetExceeded.
 *
 * Notes:
 *  - Estimation, not metering. We use the prices configured in `ai.pricing` and
 *    the prompt/completion token counts the API returns. A bad estimate is a
 *    rounding error, not a billing one — OpenAI's invoice is the ground truth.
 *  - Day boundary is UTC, not the company timezone. This keeps the cache key
 *    cheap (one expiry per company per UTC day) and the under-counting at the
 *    +/- 24h edge is acceptable.
 *  - Cents are integers throughout. Sub-cent amounts are rounded up so we never
 *    under-charge.
 */
final class BudgetGuard
{
    public function __construct(
        private readonly Repository $cache,
        /** @var array{chat_prompt_per_1k: float, chat_completion_per_1k: float, whisper_per_minute: float} */
        private readonly array $pricing,
        private readonly int $dailyCapCents,
    ) {}

    /**
     * Throws if the company has already exceeded its daily cap. Call this
     * before every paid OpenAI request.
     */
    public function assertHasBudget(Company $company, ?CarbonImmutable $now = null): void
    {
        $spent = $this->spentToday($company, $now);

        if ($spent >= $this->dailyCapCents) {
            throw BudgetExceeded::forCompany($company, $spent, $this->dailyCapCents);
        }
    }

    public function spentToday(Company $company, ?CarbonImmutable $now = null): int
    {
        /** @var int $spent */
        $spent = $this->cache->get($this->key($company, $now), 0);

        return (int) $spent;
    }

    public function dailyCapCents(): int
    {
        return $this->dailyCapCents;
    }

    /**
     * Record chat usage. Token counts come from the API response.
     */
    public function recordChatUsage(
        Company $company,
        int $promptTokens,
        int $completionTokens,
        ?CarbonImmutable $now = null,
    ): int {
        $cents = $this->chatCostCents($promptTokens, $completionTokens);

        return $this->add($company, $cents, $now);
    }

    /**
     * Record whisper usage. Duration comes from the response (or a conservative
     * estimate from file size when the API doesn't return it).
     */
    public function recordWhisperUsage(Company $company, float $minutes, ?CarbonImmutable $now = null): int
    {
        $cents = $this->whisperCostCents($minutes);

        return $this->add($company, $cents, $now);
    }

    public function chatCostCents(int $promptTokens, int $completionTokens): int
    {
        $usd = ($promptTokens / 1000) * $this->pricing['chat_prompt_per_1k']
            + ($completionTokens / 1000) * $this->pricing['chat_completion_per_1k'];

        return (int) ceil($usd);
    }

    public function whisperCostCents(float $minutes): int
    {
        $usd = $minutes * $this->pricing['whisper_per_minute'];

        return (int) ceil($usd);
    }

    private function add(Company $company, int $cents, ?CarbonImmutable $now): int
    {
        $key = $this->key($company, $now);

        // First write seeds the key with a 25h TTL — the extra hour absorbs any
        // clock skew across the cluster.
        if (! $this->cache->has($key)) {
            $this->cache->put($key, 0, 25 * 60 * 60);
        }

        return (int) $this->cache->increment($key, $cents);
    }

    private function key(Company $company, ?CarbonImmutable $now): string
    {
        $date = ($now ?? CarbonImmutable::now('UTC'))->utc()->toDateString();

        return "ai:budget:company:{$company->id}:{$date}";
    }
}
