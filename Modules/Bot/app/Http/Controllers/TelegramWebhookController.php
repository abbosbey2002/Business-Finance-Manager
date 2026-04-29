<?php

declare(strict_types=1);

namespace Modules\Bot\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Bot\Jobs\ProcessTelegramUpdate;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The single entry-point Telegram talks to.
 *
 * Path-based authentication: the webhook URL is `/telegram/webhook/{secret}`
 * and the secret is derived from the bot token by default. Telegram is the
 * only party that knows it — anyone else gets a 404.
 *
 * Body validation is intentionally permissive: we trust the path secret and
 * defer payload validation to the job, because a malformed payload should
 * still get a 200 (the webhook spec asks for it) — Telegram resends on 5xx
 * and we don't want to retry junk.
 */
final class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request, string $secret): JsonResponse
    {
        $expected = (string) config('telegram-bot.webhook_secret');

        if ($expected === '' || ! hash_equals($expected, $secret)) {
            throw new NotFoundHttpException;
        }

        /** @var array<string, mixed> $payload */
        $payload = $request->all();

        ProcessTelegramUpdate::dispatch($payload);

        return new JsonResponse(['ok' => true]);
    }
}
