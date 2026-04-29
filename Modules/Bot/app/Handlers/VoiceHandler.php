<?php

declare(strict_types=1);

namespace Modules\Bot\Handlers;

use App\Models\User;
use Modules\Ai\Exceptions\AiException;
use Modules\Ai\Exceptions\BudgetExceeded;
use Modules\Ai\Services\Contracts\IntentClassifier;
use Modules\Ai\Services\Contracts\TranscriptionService;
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
 * Voice → Whisper → IntentClassifier → confirm prompt.
 *
 * The downloaded audio file is removed eagerly in a `finally` block — voice
 * notes accumulate quickly and there is no reason to keep the bytes once we
 * have the transcript. The flow is fully synchronous within the queue worker;
 * the user sees a single "processing…" message followed by the result.
 */
final class VoiceHandler implements Handler
{
    public function __construct(
        private readonly TelegramClient $telegram,
        private readonly ConversationStore $conversation,
        private readonly KeyboardFactory $keyboards,
        private readonly ReplyFormatter $replies,
        private readonly TranscriptionService $whisper,
        private readonly IntentClassifier $classifier,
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
        $fileId = (string) $update->voiceFileId;

        if ($fileId === '') {
            $this->telegram->sendMessage($update->chatId, $this->replies->genericError($locale));

            return;
        }

        $company = $this->resolveCompany($user);
        if ($company === null) {
            $this->telegram->sendMessage($update->chatId, $this->replies->genericError($locale));

            return;
        }

        $this->telegram->sendMessage($update->chatId, $this->replies->processing($locale));

        $audioPath = null;

        try {
            $audioPath = $this->telegram->downloadFile($fileId);

            $transcription = $this->whisper->transcribe($company, $audioPath, $locale);

            if (trim($transcription->text) === '') {
                $this->telegram->sendMessage($update->chatId, $this->replies->couldNotUnderstand($locale));

                return;
            }

            $intent = $this->classifier->classify($company, $transcription->text, $locale);
        } catch (BudgetExceeded) {
            $this->telegram->sendMessage($update->chatId, $this->replies->budgetExhausted($locale));

            return;
        } catch (AiException) {
            $this->telegram->sendMessage($update->chatId, $this->replies->couldNotUnderstand($locale));

            return;
        } finally {
            if ($audioPath !== null && is_file($audioPath)) {
                @unlink($audioPath);
            }
        }

        if (! $intent->isTransactionCreate()) {
            $reply = $intent->needsClarification()
                ? $this->replies->clarificationRequired($locale, (string) $intent->clarification)
                : $this->replies->couldNotUnderstand($locale);
            $this->telegram->sendMessage($update->chatId, $reply);

            return;
        }

        $pending = IntentToPending::from($intent, 'voice');

        if ($pending === null) {
            $this->telegram->sendMessage($update->chatId, $this->replies->couldNotUnderstand($locale));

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
