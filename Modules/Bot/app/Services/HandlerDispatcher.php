<?php

declare(strict_types=1);

namespace Modules\Bot\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Modules\Bot\DTOs\Update;
use Modules\Bot\Handlers\CallbackQueryHandler;
use Modules\Bot\Handlers\ContactHandler;
use Modules\Bot\Handlers\MenuShortcutHandler;
use Modules\Bot\Handlers\PhotoHandler;
use Modules\Bot\Handlers\StartHandler;
use Modules\Bot\Handlers\TextHandler;
use Modules\Bot\Handlers\VoiceHandler;
use Modules\Bot\Services\Contracts\TelegramClient;
use Modules\Bot\Support\LocaleResolver;
use Throwable;

/**
 * Picks the right handler for an incoming update.
 *
 * Routing rules:
 *   - `/start` → {@see StartHandler}
 *   - contact share → {@see ContactHandler} (only path that may run without a
 *     linked user)
 *   - linked user + voice/photo/text/callback → respective handler
 *   - linked user + text matching a menu label → {@see MenuShortcutHandler}
 *   - everything else from a NON-linked user → polite "share contact" reply
 *
 * The dispatcher also catches handler-level exceptions and replies with a
 * generic error so a bug doesn't leave the user hanging.
 */
final class HandlerDispatcher
{
    public function __construct(
        private readonly TelegramClient $telegram,
        private readonly ReplyFormatter $replies,
        private readonly StartHandler $start,
        private readonly ContactHandler $contact,
        private readonly TextHandler $text,
        private readonly VoiceHandler $voice,
        private readonly PhotoHandler $photo,
        private readonly CallbackQueryHandler $callback,
        private readonly MenuShortcutHandler $menu,
    ) {}

    public function dispatch(Update $update, ?User $user): void
    {
        try {
            $this->route($update, $user);
        } catch (Throwable $e) {
            Log::error('Bot handler crashed', [
                'kind' => $update->kind,
                'chat_id' => $update->chatId,
                'error' => $e->getMessage(),
            ]);

            if ($update->chatId !== 0) {
                $locale = LocaleResolver::resolve($user, $update);
                $this->telegram->sendMessage($update->chatId, $this->replies->genericError($locale));
            }
        }
    }

    private function route(Update $update, ?User $user): void
    {
        if ($update->kind === Update::KIND_COMMAND && $update->command === 'start') {
            $this->start->handle($update, $user);

            return;
        }

        if ($update->kind === Update::KIND_CONTACT) {
            $this->contact->handle($update, $user);

            return;
        }

        if ($user === null) {
            // Anything else from a non-linked chat just nudges them back to
            // /start. Keeps the flow predictable.
            $this->start->handle($update, $user);

            return;
        }

        match ($update->kind) {
            Update::KIND_VOICE => $this->voice->handle($update, $user),
            Update::KIND_PHOTO => $this->photo->handle($update, $user),
            Update::KIND_CALLBACK => $this->callback->handle($update, $user),
            Update::KIND_TEXT => $this->routeText($update, $user),
            Update::KIND_COMMAND => $this->routeCommand($update, $user),
            default => null,
        };
    }

    private function routeText(Update $update, User $user): void
    {
        $text = (string) $update->text;
        if (in_array($text, KeyboardFactory::menuLabels(), true)) {
            $this->menu->handle($update, $user);

            return;
        }

        $this->text->handle($update, $user);
    }

    private function routeCommand(Update $update, User $user): void
    {
        // /help and any future top-level command land here. /start has its
        // own branch above. For now we treat unknown commands as plain text
        // so users typing "/expense 5 mln" still get parsed.
        $this->text->handle($update, $user);
    }
}
