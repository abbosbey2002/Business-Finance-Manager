<?php

declare(strict_types=1);

namespace Modules\Bot\Providers;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Support\Facades\Cache;
use Modules\Bot\Console\WebhookCommand;
use Modules\Bot\Services\Contracts\ConversationStore;
use Modules\Bot\Services\Contracts\TelegramClient;
use Modules\Bot\Services\ConversationStore\CacheConversationStore;
use Modules\Bot\Services\TelegramClient\SdkTelegramClient;
use Nwidart\Modules\Support\ModuleServiceProvider;
use Telegram\Bot\Api;

class BotServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Bot';

    protected string $nameLower = 'bot';

    /**
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->singleton(ConversationStore::class, function (): ConversationStore {
            /** @var CacheRepository $cache */
            $cache = Cache::store();

            return new CacheConversationStore(
                cache: $cache,
                ttlSeconds: (int) config('telegram-bot.state_ttl', 30 * 60),
            );
        });

        $this->app->singleton(TelegramClient::class, function ($app): TelegramClient {
            return new SdkTelegramClient(
                api: $app->make(Api::class),
                filesystem: $app->make(FilesystemManager::class),
                botToken: (string) config('telegram-bot.token'),
                mediaDisk: (string) config('telegram-bot.media_disk', 'local'),
                mediaDir: (string) config('telegram-bot.media_dir', 'telegram'),
            );
        });

        if ($this->app->runningInConsole()) {
            $this->commands([WebhookCommand::class]);
        }
    }
}
