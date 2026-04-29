<?php

declare(strict_types=1);

namespace Modules\Bot\Handlers;

use App\Models\User;
use Modules\Ai\DTOs\Intent;
use Modules\Ai\Exceptions\BudgetExceeded;
use Modules\Ai\Services\Contracts\AnswerGenerator;
use Modules\Ai\Services\Contracts\IntentClassifier;
use Modules\Bot\DTOs\ConversationState;
use Modules\Bot\DTOs\Update;
use Modules\Bot\Services\Contracts\ConversationStore;
use Modules\Bot\Services\Contracts\TelegramClient;
use Modules\Bot\Services\KeyboardFactory;
use Modules\Bot\Services\ReplyFormatter;
use Modules\Bot\Support\IntentToPending;
use Modules\Bot\Support\LocaleResolver;
use Modules\Company\Models\Company;
use Modules\Company\Services\Contracts\CompanyService;

/**
 * Free-form text from a linked user.
 *
 * Three branches:
 *   1. The text is a menu-button label → handled in {@see MenuShortcutRouter}
 *      *before* this handler is reached, so by the time we are here the text
 *      is genuine input.
 *   2. The classifier returns `transaction_create` → push pending + confirm.
 *   3. The classifier returns `query` → tool-calling Q&A round.
 *   4. Anything else → polite "didn't understand" reply with a hint.
 */
final class TextHandler implements Handler
{
    public function __construct(
        private readonly TelegramClient $telegram,
        private readonly ConversationStore $conversation,
        private readonly KeyboardFactory $keyboards,
        private readonly ReplyFormatter $replies,
        private readonly IntentClassifier $classifier,
        private readonly AnswerGenerator $answerer,
        private readonly CompanyService $companies,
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
        $text = (string) $update->text;

        $company = $this->resolveCompany($user);
        if ($company === null) {
            // No company yet — instruct via a short message; full onboarding
            // happens on the dashboard.
            $this->telegram->sendMessage($update->chatId, $this->replies->genericError($locale));

            return;
        }

        try {
            $intent = $this->classifier->classify($company, $text, $locale);
        } catch (BudgetExceeded) {
            $this->telegram->sendMessage($update->chatId, $this->replies->budgetExhausted($locale));

            return;
        }

        if ($intent->isQuery()) {
            $this->answerQuery($update, $company, $text, $locale);

            return;
        }

        if ($intent->isTransactionCreate()) {
            $this->offerConfirm($update, $intent, $locale, source: 'text');

            return;
        }

        $reply = $intent->needsClarification()
            ? $this->replies->clarificationRequired($locale, (string) $intent->clarification)
            : $this->replies->couldNotUnderstand($locale);

        $this->telegram->sendMessage($update->chatId, $reply);
    }

    private function offerConfirm(Update $update, Intent $intent, string $locale, string $source): void
    {
        $pending = IntentToPending::from($intent, $source);

        if ($pending === null) {
            $this->telegram->sendMessage(
                $update->chatId,
                $this->replies->clarificationRequired($locale, (string) ($intent->clarification ?? '...')),
            );

            return;
        }

        $this->conversation->save(
            $update->chatId,
            new ConversationState(ConversationState::PHASE_PENDING_CONFIRM, $pending),
        );

        $this->telegram->sendMessage(
            $update->chatId,
            $this->replies->transactionConfirmPrompt($locale, $pending),
            $this->keyboards->confirmTransaction(
                $this->replies->confirmLabel($locale),
                $this->replies->cancelLabel($locale),
            ),
        );
    }

    private function answerQuery(Update $update, Company $company, string $text, string $locale): void
    {
        try {
            $answer = $this->answerer->answer($company, $text, $locale);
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
