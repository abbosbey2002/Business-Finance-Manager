<?php

declare(strict_types=1);

namespace Modules\Forecast\Services;

use App\Support\Money;
use Modules\Forecast\DTOs\Forecast;
use Modules\Forecast\DTOs\ProjectionPoint;
use Modules\Forecast\Jobs\RunDailyForecasts;

/**
 * Builds the user-facing alert text emitted by {@see RunDailyForecasts}
 * and the bot summary returned from the 📈 Hisobot menu button.
 *
 * Locale-aware (uz/ru/en). Money is rendered via the {@see Money} value
 * object so the thin-space thousand separator matches the rest of the UI.
 *
 * Two surfaces share this builder, ensuring the breach line in a Telegram
 * push and the summary the bot shows on demand are worded identically.
 */
final class AlertMessageBuilder
{
    public function breach(Forecast $forecast, ProjectionPoint $breach, int $thresholdMinor, string $locale = 'uz'): string
    {
        $now = $forecast->generatedAt->startOfDay();
        $daysUntil = (int) $now->diffInDays($breach->date);
        $balanceFmt = Money::fromMinor($breach->expectedMinor, $breach->currency)->format($locale);
        $thresholdFmt = Money::fromMinor($thresholdMinor, $breach->currency)->format($locale);
        $dateFmt = $breach->date->toDateString();

        return match ($locale) {
            'ru' => "⚠️ Прогноз кэш-флоу\n"
                ."Через {$daysUntil} дн. ({$dateFmt}) баланс может опуститься до {$balanceFmt} — ниже минимума {$thresholdFmt}.",
            'en' => "⚠️ Cash-flow alert\n"
                ."In {$daysUntil} days ({$dateFmt}) the projected balance dips to {$balanceFmt} — below your {$thresholdFmt} minimum.",
            default => "⚠️ Bashorat ogohlantirishi\n"
                ."{$daysUntil} kun ichida ({$dateFmt}) balans {$balanceFmt} gacha tushishi mumkin — sizning {$thresholdFmt} minimumingizdan past.",
        };
    }

    public function summary(Forecast $forecast, int $thresholdMinor, string $locale = 'uz'): string
    {
        $current = Money::fromMinor($forecast->startingBalanceMinor, $forecast->currency)->format($locale);
        $endpoint = $forecast->points !== [] ? $forecast->points[count($forecast->points) - 1] : null;
        $endLabel = $endpoint instanceof ProjectionPoint
            ? Money::fromMinor($endpoint->expectedMinor, $endpoint->currency)->format($locale)
            : '—';
        $recurrencesCount = count($forecast->recurrences);

        $head = match ($locale) {
            'ru' => "📈 Прогноз на {$forecast->horizonDays} дн.",
            'en' => "📈 {$forecast->horizonDays}-day forecast",
            default => "📈 {$forecast->horizonDays} kunlik bashorat",
        };

        $body = match ($locale) {
            'ru' => "• Сейчас: {$current}\n• Через {$forecast->horizonDays} дн.: {$endLabel}\n• Регулярных потоков: {$recurrencesCount}",
            'en' => "• Now: {$current}\n• In {$forecast->horizonDays} days: {$endLabel}\n• Recurring streams: {$recurrencesCount}",
            default => "• Hozir: {$current}\n• {$forecast->horizonDays} kundan keyin: {$endLabel}\n• Aniqlangan muntazam tushum-chiqimlar: {$recurrencesCount}",
        };

        $tail = $forecast->breach !== null
            ? "\n\n".$this->breach($forecast, $forecast->breach, $thresholdMinor, $locale)
            : "\n\n".match ($locale) {
                'ru' => '✅ Минимум не пробит в горизонте.',
                'en' => '✅ Threshold holds across the horizon.',
                default => "✅ Bashorat davomida minimum chegaradan o'tilmaydi.",
            };

        return $head."\n".$body.$tail;
    }
}
