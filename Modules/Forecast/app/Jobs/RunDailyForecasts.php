<?php

declare(strict_types=1);

namespace Modules\Forecast\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Bot\Services\Contracts\TelegramClient;
use Modules\Company\Models\Company;
use Modules\Forecast\Models\ForecastAlert;
use Modules\Forecast\Models\ForecastThreshold;
use Modules\Forecast\Services\AlertMessageBuilder;
use Modules\Forecast\Services\Contracts\ForecastService;
use Throwable;

/**
 * The "watcher" — fires daily at 09:00 (see ForecastServiceProvider).
 *
 * For every company with an active threshold:
 *   1. Run a projection across `horizon_days`.
 *   2. If the FIRST breach lies within `notify_within_days` from today AND
 *      we haven't sent an alert in the last `alert_throttle_seconds`, write
 *      a row to `forecast_alerts` and push a Telegram message to every
 *      linked user (those with non-null `telegram_id`).
 *
 * Throttling rule:
 *   - "Same breach" = same date AND same company. If the projection moved
 *     the breach further out, that's news worth re-alerting about.
 */
final class RunDailyForecasts implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function handle(
        ForecastService $forecasts,
        AlertMessageBuilder $messages,
        TelegramClient $telegram,
    ): void {
        $throttle = (int) config('forecast.alert_throttle_seconds', 24 * 60 * 60);

        ForecastThreshold::query()
            ->where('is_active', true)
            ->with('company')
            ->each(function (ForecastThreshold $threshold) use ($forecasts, $messages, $telegram, $throttle): void {
                /** @var Company|null $company */
                $company = $threshold->company;
                if ($company === null) {
                    return;
                }

                try {
                    $forecast = $forecasts->project($company, $threshold->horizon_days, $threshold->min_balance_minor);
                } catch (Throwable $e) {
                    Log::error('Forecast projection failed', [
                        'company_id' => $company->id,
                        'error' => $e->getMessage(),
                    ]);

                    return;
                }

                if ($forecast->breach === null) {
                    return;
                }

                $now = Carbon::now($company->timezone ?: 'UTC')->startOfDay();
                $breachDate = $forecast->breach->date;
                $daysUntil = (int) $now->diffInDays($breachDate);

                if ($daysUntil > $threshold->notify_within_days) {
                    return; // Breach is too far out to nag about today.
                }

                $recent = ForecastAlert::query()
                    ->where('company_id', $company->id)
                    ->where('breach_date', $breachDate->toDateString())
                    ->where('created_at', '>=', now()->subSeconds($throttle))
                    ->exists();

                if ($recent) {
                    return;
                }

                $message = $messages->breach($forecast, $forecast->breach, $threshold->min_balance_minor);

                $alert = ForecastAlert::query()->create([
                    'company_id' => $company->id,
                    'threshold_id' => $threshold->id,
                    'breach_date' => $breachDate->toDateString(),
                    'projected_balance_minor' => $forecast->breach->expectedMinor,
                    'threshold_minor' => $threshold->min_balance_minor,
                    'currency' => $forecast->currency,
                    'message' => $message,
                ]);

                $sentToAtLeastOne = false;
                $this->linkedChatIds($company)->each(function (string $chatId) use ($telegram, $message, $alert, &$sentToAtLeastOne): void {
                    try {
                        $telegram->sendMessage((int) $chatId, $message);
                        $sentToAtLeastOne = true;
                    } catch (Throwable $e) {
                        Log::warning('Forecast alert push failed', [
                            'company_id' => $alert->company_id,
                            'chat_id' => $chatId,
                            'error' => $e->getMessage(),
                        ]);
                    }
                });

                if ($sentToAtLeastOne) {
                    $alert->forceFill(['sent_at' => now()])->save();
                }
            });
    }

    /**
     * Telegram chat IDs of every company member who has linked the bot.
     *
     * @return Collection<int, string>
     */
    private function linkedChatIds(Company $company): Collection
    {
        return User::query()
            ->whereNotNull('telegram_id')
            ->whereExists(function ($query) use ($company): void {
                $query->select(DB::raw(1))
                    ->from('company_members')
                    ->whereColumn('company_members.user_id', 'users.id')
                    ->where('company_members.company_id', $company->id);
            })
            ->pluck('telegram_id');
    }
}
