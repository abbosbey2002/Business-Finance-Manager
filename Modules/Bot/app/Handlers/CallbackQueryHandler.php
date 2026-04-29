<?php

declare(strict_types=1);

namespace Modules\Bot\Handlers;

use App\Models\User;
use App\Support\Data\CreateTransactionData;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Modules\Bot\DTOs\ConversationState;
use Modules\Bot\DTOs\PendingTransaction;
use Modules\Bot\DTOs\Update;
use Modules\Bot\Services\Contracts\ConversationStore;
use Modules\Bot\Services\Contracts\TelegramClient;
use Modules\Bot\Services\KeyboardFactory;
use Modules\Bot\Services\ReplyFormatter;
use Modules\Bot\Support\CategoryResolver;
use Modules\Bot\Support\LocaleResolver;
use Modules\Company\Models\Company;
use Modules\Company\Services\Contracts\CompanyService;
use Modules\Transaction\Models\Transaction;
use Modules\Transaction\Services\Contracts\TransactionService;
use RuntimeException;
use Throwable;

/**
 * Handles ✅ Confirm / 🗑 Cancel inline buttons.
 *
 * Strict invariants:
 *   - the chat must currently be in `PHASE_PENDING_CONFIRM` with a populated
 *     `pending` payload — anything else is a stale callback (the user hit a
 *     button on an old message); we just ack and ignore.
 *   - the user must be linked; orphan callbacks fall through to the share-
 *     contact prompt.
 *   - on confirm, we resolve the hint to a real Category for the company and
 *     create the Transaction via the service contract — never via the model
 *     directly, so audit-log / scoping side-effects fire.
 */
final class CallbackQueryHandler implements Handler
{
    public function __construct(
        private readonly TelegramClient $telegram,
        private readonly ConversationStore $conversation,
        private readonly ReplyFormatter $replies,
        private readonly TransactionService $transactions,
        private readonly CategoryResolver $categories,
        private readonly CompanyService $companies,
    ) {}

    public function handle(Update $update, ?User $user): void
    {
        $callbackId = (string) $update->callbackQueryId;
        $data = (string) $update->callbackData;

        if ($callbackId === '') {
            return;
        }

        // Always ack to clear the spinner — even on errors below.
        $this->telegram->answerCallbackQuery($callbackId);

        if ($user === null) {
            $this->telegram->sendMessage(
                $update->chatId,
                $this->replies->pleaseShareContact(LocaleResolver::resolve(null, $update)),
            );

            return;
        }

        $locale = LocaleResolver::resolve($user, $update);
        $state = $this->conversation->load($update->chatId);

        if (! $state->isPendingConfirm() || $state->pending === null) {
            // Stale or already-consumed callback — politely no-op.
            return;
        }

        $pending = $state->pending;

        if ($data === KeyboardFactory::CALLBACK_CANCEL) {
            $this->conversation->save($update->chatId, new ConversationState(ConversationState::PHASE_IDLE));

            if ($update->messageId !== null) {
                $this->telegram->editMessageText($update->chatId, $update->messageId, $this->replies->transactionCancelled($locale));
            } else {
                $this->telegram->sendMessage($update->chatId, $this->replies->transactionCancelled($locale));
            }

            return;
        }

        if ($data !== KeyboardFactory::CALLBACK_CONFIRM) {
            return;
        }

        $company = $this->resolveCompany($user);
        if ($company === null) {
            $this->telegram->sendMessage($update->chatId, $this->replies->genericError($locale));

            return;
        }

        try {
            $transaction = $this->saveTransaction($user, $company, $pending);
        } catch (Throwable) {
            $this->telegram->sendMessage($update->chatId, $this->replies->genericError($locale));

            return;
        }

        $this->conversation->save($update->chatId, new ConversationState(ConversationState::PHASE_IDLE));

        $body = $this->replies->transactionSaved($locale, $pending, $transaction->id);

        if ($update->messageId !== null) {
            $this->telegram->editMessageText($update->chatId, $update->messageId, $body);

            return;
        }

        $this->telegram->sendMessage($update->chatId, $body);
    }

    private function saveTransaction(User $user, Company $company, PendingTransaction $pending): Transaction
    {
        $category = $this->categories->resolve($company, $pending->type, $pending->categoryHint);

        if ($category === null) {
            throw new RuntimeException('No category available for company '.$company->id.' / type '.$pending->type);
        }

        $occurredOn = $pending->occurredOn !== null
            ? CarbonImmutable::parse($pending->occurredOn)
            : CarbonImmutable::now($company->timezone ?: 'UTC');

        $data = new CreateTransactionData(
            type: $pending->type,
            categoryId: $category->id,
            amount: Money::fromMinor($pending->amountMinor, $pending->currency),
            occurredOn: $occurredOn,
            note: $pending->note,
            source: Transaction::SOURCE_BOT,
            sourceMeta: [
                'channel' => 'telegram',
                'input' => $pending->source,
                'transcript' => $pending->sourceText,
            ],
        );

        return $this->transactions->create($company, $user, $data);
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
