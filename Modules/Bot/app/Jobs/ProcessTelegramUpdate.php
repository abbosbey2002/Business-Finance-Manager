<?php

declare(strict_types=1);

namespace Modules\Bot\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\Bot\DTOs\Update;
use Modules\Bot\Services\HandlerDispatcher;

/**
 * Pulls a queued Telegram update through the {@see HandlerDispatcher}.
 *
 * Webhook controller persists the raw payload and dispatches this job; the
 * worker re-parses the payload here so the controller stays free of business
 * logic and Telegram never has to wait for OpenAI.
 *
 * Why pass the raw array (not a parsed Update DTO) into the job:
 *   - Update has rich types (CarbonImmutable later, etc.) which serialise
 *     awkwardly across queues. The raw payload is just JSON and survives
 *     redis-to-worker hops cleanly.
 */
final class ProcessTelegramUpdate implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(public array $payload) {}

    public function handle(HandlerDispatcher $dispatcher): void
    {
        $update = Update::fromPayload($this->payload);

        if ($update->chatId === 0 || $update->kind === Update::KIND_UNHANDLED) {
            return;
        }

        $user = User::query()->where('telegram_id', (string) $update->chatId)->first();

        $dispatcher->dispatch($update, $user);
    }
}
