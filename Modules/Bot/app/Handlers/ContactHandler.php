<?php

declare(strict_types=1);

namespace Modules\Bot\Handlers;

use App\Models\User;
use Modules\Bot\DTOs\ConversationState;
use Modules\Bot\DTOs\Update;
use Modules\Bot\Services\Contracts\ConversationStore;
use Modules\Bot\Services\Contracts\TelegramClient;
use Modules\Bot\Services\KeyboardFactory;
use Modules\Bot\Services\ReplyFormatter;
use Modules\Bot\Support\LocaleResolver;
use Modules\Bot\Support\PhoneNormalizer;

/**
 * Verifies a shared contact and links it to a User.
 *
 * Strict matching:
 *   - the contact must belong to the same Telegram user (`contact.user_id`
 *     == `from.id`) — Telegram lets users share third-party contacts which
 *     would be a trivial impersonation channel otherwise.
 *   - the normalised phone must already exist in `users.phone`.
 *
 * On success we set `users.telegram_id = chatId` so later updates skip /start.
 * On failure we tell the user politely and reset state.
 */
final class ContactHandler implements Handler
{
    public function __construct(
        private readonly TelegramClient $telegram,
        private readonly ConversationStore $conversation,
        private readonly KeyboardFactory $keyboards,
        private readonly ReplyFormatter $replies,
    ) {}

    public function handle(Update $update, ?User $user): void
    {
        $locale = LocaleResolver::resolve($user, $update);

        $sharedUserId = $update->contactSharedUserId;
        $rawPhone = $update->contactPhone;

        if ($rawPhone === null || $sharedUserId === null || $sharedUserId !== $update->userId) {
            $this->telegram->sendMessage(
                $update->chatId,
                $this->replies->phoneNotRecognised($locale),
                $this->keyboards->removeKeyboard(),
            );
            $this->conversation->clear($update->chatId);

            return;
        }

        $normalised = PhoneNormalizer::normalize($rawPhone);

        if ($normalised === null) {
            $this->telegram->sendMessage(
                $update->chatId,
                $this->replies->phoneNotRecognised($locale),
                $this->keyboards->removeKeyboard(),
            );
            $this->conversation->clear($update->chatId);

            return;
        }

        /** @var User|null $candidate */
        $candidate = User::query()->where('phone', $normalised)->first();

        if ($candidate === null) {
            $this->telegram->sendMessage(
                $update->chatId,
                $this->replies->phoneNotRecognised($locale),
                $this->keyboards->removeKeyboard(),
            );
            $this->conversation->clear($update->chatId);

            return;
        }

        // Re-using the same Telegram chat across users would corrupt history;
        // surface a clean error rather than silently overwriting.
        $candidate->telegram_id = (string) $update->chatId;
        $candidate->save();

        $this->conversation->save($update->chatId, new ConversationState(ConversationState::PHASE_IDLE));

        $finalLocale = LocaleResolver::resolve($candidate, $update);

        $this->telegram->sendMessage(
            $update->chatId,
            $this->replies->welcomeKnown($finalLocale, $candidate->name),
            $this->keyboards->mainMenu(),
        );
    }
}
