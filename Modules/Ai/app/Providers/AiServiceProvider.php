<?php

declare(strict_types=1);

namespace Modules\Ai\Providers;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;
use Modules\Ai\Services\AnswerGenerator\OpenAiAnswerGenerator;
use Modules\Ai\Services\Contracts\AnswerGenerator;
use Modules\Ai\Services\Contracts\IntentClassifier;
use Modules\Ai\Services\Contracts\ReceiptVision;
use Modules\Ai\Services\Contracts\TranscriptionService;
use Modules\Ai\Services\IntentClassifier\OpenAiIntentClassifier;
use Modules\Ai\Services\ReceiptVision\OpenAiReceiptVision;
use Modules\Ai\Services\Transcription\WhisperClient;
use Modules\Ai\Support\BudgetGuard;
use Modules\Ai\Tools\ToolRegistry;
use Nwidart\Modules\Support\ModuleServiceProvider;
use OpenAI\Contracts\ClientContract;

class AiServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Ai';

    protected string $nameLower = 'ai';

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

        $this->app->singleton(BudgetGuard::class, function (): BudgetGuard {
            /** @var array{chat_prompt_per_1k: float, chat_completion_per_1k: float, whisper_per_minute: float} $pricing */
            $pricing = config('ai.pricing');
            /** @var CacheRepository $cache */
            $cache = Cache::store();

            return new BudgetGuard(
                cache: $cache,
                pricing: $pricing,
                dailyCapCents: (int) config('ai.daily_budget_cents', 200),
            );
        });

        $this->app->bind(TranscriptionService::class, function ($app): WhisperClient {
            return new WhisperClient(
                openai: $app->make(ClientContract::class),
                budget: $app->make(BudgetGuard::class),
                model: (string) config('ai.whisper_model', 'whisper-1'),
                maxBytes: (int) config('ai.whisper_max_bytes', 25 * 1024 * 1024),
                maxSeconds: (int) config('ai.whisper_max_seconds', 60),
            );
        });

        $this->app->bind(IntentClassifier::class, function ($app): OpenAiIntentClassifier {
            return new OpenAiIntentClassifier(
                openai: $app->make(ClientContract::class),
                budget: $app->make(BudgetGuard::class),
                model: (string) config('ai.chat_model', 'gpt-4o-mini'),
            );
        });

        $this->app->bind(ReceiptVision::class, function ($app): OpenAiReceiptVision {
            return new OpenAiReceiptVision(
                openai: $app->make(ClientContract::class),
                budget: $app->make(BudgetGuard::class),
                model: (string) config('ai.chat_model', 'gpt-4o-mini'),
                maxBytes: (int) config('ai.whisper_max_bytes', 25 * 1024 * 1024),
            );
        });

        $this->app->bind(AnswerGenerator::class, function ($app): OpenAiAnswerGenerator {
            return new OpenAiAnswerGenerator(
                openai: $app->make(ClientContract::class),
                budget: $app->make(BudgetGuard::class),
                tools: ToolRegistry::default($app),
                model: (string) config('ai.chat_model', 'gpt-4o-mini'),
                maxRounds: (int) config('ai.max_tool_rounds', 4),
            );
        });
    }
}
