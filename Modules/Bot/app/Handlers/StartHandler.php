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

/**
 * /start — entry point.
 *
 * If the user is already linked, we just say hi and show the menu. Otherwise
 * we pin the conversation in `awaiting_phone` and ask them to share their
 * contact via the request_contact button.
 */
final class StartHandler implements Handler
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

        if ($user !== null) {
            $this->conversation->save($update->chatId, new ConversationState(ConversationState::PHASE_IDLE));
            $this->telegram->sendMessage(
                $update->chatId,
                $this->replies->welcomeKnown($locale, $user->name),
                $this->keyboards->mainMenu(),
            );

            return;
        }

        $this->conversation->save(
            $update->chatId,
            new ConversationState(ConversationState::PHASE_AWAITING_PHONE),
        );

        $this->telegram->sendMessage(
            $update->chatId,
            $this->replies->welcomeUnknown($locale),
            $this->keyboards->requestContact($this->replies->shareContactButton($locale)),
        );
    }
}
