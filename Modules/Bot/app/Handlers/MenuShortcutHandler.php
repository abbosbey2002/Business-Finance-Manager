<?php

declare(strict_types=1);

namespace Modules\Bot\Handlers;

use App\Models\User;
use Modules\Ai\Exceptions\BudgetExceeded;
use Modules\Ai\Services\Contracts\AnswerGenerator;
use Modules\Bot\DTOs\Update;
use Modules\Bot\Services\Contracts\TelegramClient;
use Modules\Bot\Services\KeyboardFactory;
use Modules\Bot\Services\ReplyFormatter;
use Modules\Bot\Support\LocaleResolver;
use Modules\Company\Models\Company;
use Modules\Company\Services\Contracts\CompanyService;
use Modules\Forecast\Models\ForecastThreshold;
use Modules\Forecast\Services\AlertMessageBuilder;
use Modules\Forecast\Services\Contracts\ForecastService;
use Throwable;

/**
 * Routes the persistent reply-keyboard taps.
 *
 * The five menu buttons are *labels* the client renders as plain text. Two of
 * them (📊 Bu oy / 📈 Hisobot) trigger pre-defined Q&A questions; the other
 * three send a hint that nudges the user to type or speak naturally.
 */
final class MenuShortcutHandler implements Handler
{
    public function __construct(
        private readonly TelegramClient $telegram,
        private readonly ReplyFormatter $replies,
        private readonly AnswerGenerator $answerer,
        private readonly CompanyService $companies,
        private readonly ForecastService $forecasts,
        private readonly AlertMessageBuilder $forecastMessages,
    ) {}

    public function handle(Update $update, ?User $user): void
    {
        if ($user === null) {
            $this->telegram->sendMessage(
                $update->chatId,
                $this->replies->pleaseShareContact(LocaleResolver::resolve(null, $update)),
            );

            return;
        }

        $locale = LocaleResolver::resolve($user, $update);
        $label = (string) $update->text;

        match ($label) {
            KeyboardFactory::LABEL_ADD_EXPENSE => $this->telegram->sendMessage($update->chatId, $this->replies->addExpenseHint($locale)),
            KeyboardFactory::LABEL_ADD_INCOME => $this->telegram->sendMessage($update->chatId, $this->replies->addIncomeHint($locale)),
            KeyboardFactory::LABEL_THIS_MONTH => $this->askThisMonth($update, $user, $locale),
            KeyboardFactory::LABEL_REPORT => $this->askReport($update, $user, $locale),
            KeyboardFactory::LABEL_SETTINGS => $this->telegram->sendMessage($update->chatId, $this->replies->settingsHint($locale)),
            default => null,
        };
    }

    private function askThisMonth(Update $update, User $user, string $locale): void
    {
        $question = match ($locale) {
            'ru' => 'Сколько мы потратили в этом месяце и сколько поступило?',
            'en' => 'How much did we spend this month and how much came in?',
            default => "Bu oy qancha sarfladik va daromad qancha bo'ldi?",
        };

        $this->ask($update, $user, $question, $locale);
    }

    private function askReport(Update $update, User $user, string $locale): void
    {
        $company = $this->resolveCompany($user);
        if ($company === null) {
            $this->telegram->sendMessage($update->chatId, $this->replies->genericError($locale));

            return;
        }

        $threshold = ForecastThreshold::query()->firstOrCreate(
            ['company_id' => $company->id],
            [
                'min_balance_minor' => (int) config('forecast.default_min_balance_minor', 0),
                'horizon_days' => (int) config('forecast.horizon_days', 30),
                'notify_within_days' => (int) config('forecast.notify_within_days', 14),
                'is_active' => true,
            ],
        );

        try {
            $forecast = $this->forecasts->project($company, $threshold->horizon_days, $threshold->min_balance_minor);
        } catch (Throwable) {
            $this->telegram->sendMessage($update->chatId, $this->replies->genericError($locale));

            return;
        }

        $body = $this->forecastMessages->summary($forecast, $threshold->min_balance_minor, $locale);
        $this->telegram->sendMessage($update->chatId, $body);
    }

    private function ask(Update $update, User $user, string $question, string $locale): void
    {
        $company = $this->resolveCompany($user);
        if ($company === null) {
            $this->telegram->sendMessage($update->chatId, $this->replies->genericError($locale));

            return;
        }

        try {
            $answer = $this->answerer->answer($company, $question, $locale);
        } catch (BudgetExceeded) {
            $this->telegram->sendMessage($update->chatId, $this->replies->budgetExhausted($locale));

            return;
        }

        $body = $answer->text !== '' ? $answer->text : $this->replies->couldNotUnderstand($locale);
        $this->telegram->sendMessage($update->chatId, $body);
    }

    private function resolveCompany(User $user): ?Company
    {
        if ($user->current_company_id !== null) {
            $current = $user->currentCompany()->first();
            if ($current instanceof Company) {
                return $current;
            }
        }

        $first = $this->companies->listForUser($user)->first();

        return $first instanceof Company ? $first : null;
    }
}
