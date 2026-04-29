<?php

declare(strict_types=1);

namespace Modules\Bot\Console;

use Illuminate\Console\Command;
use Telegram\Bot\Api;
use Telegram\Bot\Exceptions\TelegramSDKException;

/**
 * Manage the Telegram webhook from the CLI.
 *
 *   php artisan bot:webhook set     register the URL + bot commands
 *   php artisan bot:webhook info    print the current webhook state
 *   php artisan bot:webhook delete  remove the webhook (Telegram will queue
 *                                   updates as if the bot was offline)
 *
 * The full webhook URL is `{TELEGRAM_WEBHOOK_URL}/telegram/webhook/{secret}`.
 * The secret defaults to a sha256 of the bot token unless TELEGRAM_WEBHOOK_SECRET
 * is set; both are read from `config/telegram-bot.php`.
 */
final class WebhookCommand extends Command
{
    protected $signature = 'bot:webhook
        {action=info : One of: set | info | delete}
        {--drop : When set, drop pending updates Telegram has queued for the bot}
    ';

    protected $description = 'Set / inspect / delete the Telegram bot webhook.';

    public function handle(Api $telegram): int
    {
        /** @var string $action */
        $action = $this->argument('action');

        return match ($action) {
            'set' => $this->setWebhook($telegram),
            'info' => $this->showInfo($telegram),
            'delete' => $this->deleteWebhook($telegram),
            default => $this->failWith("Unknown action '{$action}'. Use: set, info, delete."),
        };
    }

    private function setWebhook(Api $telegram): int
    {
        $domain = trim((string) config('telegram-bot.webhook_url'));
        $secret = trim((string) config('telegram-bot.webhook_secret'));
        $token = trim((string) config('telegram-bot.token'));

        if ($token === '') {
            return $this->failWith('TELEGRAM_BOT_TOKEN is not set in .env.');
        }

        if ($domain === '') {
            return $this->failWith('TELEGRAM_WEBHOOK_URL is not set in .env.');
        }

        if ($secret === '') {
            return $this->failWith('TELEGRAM_WEBHOOK_SECRET (or a token to derive from) is required.');
        }

        $url = rtrim($domain, '/').'/telegram/webhook/'.$secret;

        try {
            $telegram->setWebhook([
                'url' => $url,
                // Telegram echoes this back as `X-Telegram-Bot-Api-Secret-Token`
                // on every webhook request — useful when we add header
                // verification on top of the path-based secret.
                'secret_token' => substr($secret, 0, 256),
                'allowed_updates' => ['message', 'callback_query'],
                'drop_pending_updates' => (bool) $this->option('drop'),
                'max_connections' => 40,
            ]);

            $telegram->setMyCommands([
                'commands' => json_encode([
                    ['command' => 'start', 'description' => 'Botni ishga tushirish'],
                    ['command' => 'help', 'description' => 'Yordam'],
                ], JSON_THROW_ON_ERROR),
            ]);
        } catch (TelegramSDKException $e) {
            return $this->failWith("Telegram rejected the request: {$e->getMessage()}");
        }

        $this->components->info('Webhook registered.');
        $this->line("  URL:     {$url}");
        $this->line('  Updates: message, callback_query');
        $this->line('  Commands set: /start, /help');

        return self::SUCCESS;
    }

    private function showInfo(Api $telegram): int
    {
        try {
            $info = $telegram->getWebhookInfo();
        } catch (TelegramSDKException $e) {
            return $this->failWith("Telegram error: {$e->getMessage()}");
        }

        $rows = [
            ['url', (string) $info->get('url', '(none)')],
            ['has_custom_certificate', $info->get('has_custom_certificate', false) ? 'yes' : 'no'],
            ['pending_update_count', (string) $info->get('pending_update_count', 0)],
            ['last_error_date', (string) ($info->get('last_error_date') ?? '—')],
            ['last_error_message', (string) ($info->get('last_error_message') ?? '—')],
            ['max_connections', (string) ($info->get('max_connections') ?? '—')],
            ['allowed_updates', $this->stringifyList($info->get('allowed_updates', []))],
        ];

        $this->table(['key', 'value'], $rows);

        return self::SUCCESS;
    }

    private function deleteWebhook(Api $telegram): int
    {
        try {
            $telegram->deleteWebhook();
        } catch (TelegramSDKException $e) {
            return $this->failWith("Telegram error: {$e->getMessage()}");
        }

        $this->components->info('Webhook deleted. Telegram will not push updates until you set it again.');

        return self::SUCCESS;
    }

    private function failWith(string $message): int
    {
        $this->components->error($message);

        return self::FAILURE;
    }

    private function stringifyList(mixed $value): string
    {
        if (is_iterable($value)) {
            $parts = [];
            foreach ($value as $item) {
                $parts[] = is_scalar($item) ? (string) $item : json_encode($item);
            }

            return implode(',', $parts);
        }

        return is_scalar($value) ? (string) $value : '';
    }
}
