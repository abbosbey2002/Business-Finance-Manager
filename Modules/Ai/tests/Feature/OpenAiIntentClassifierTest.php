<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Ai\DTOs\Intent;
use Modules\Ai\Services\Contracts\IntentClassifier;
use Modules\Company\Services\Contracts\CompanyService;
use OpenAI\Contracts\ClientContract;
use OpenAI\Laravel\Facades\OpenAI;
use OpenAI\Responses\Chat\CreateResponse;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var CompanyService $companies */
    $companies = app(CompanyService::class);
    $owner = User::factory()->create();
    $this->company = $companies->createForOwner($owner, 'Acme');
});

function fakeChatJson(array $payload, array $usage = ['prompt_tokens' => 100, 'completion_tokens' => 30]): CreateResponse
{
    return CreateResponse::fake([
        'choices' => [[
            'index' => 0,
            'finish_reason' => 'stop',
            'message' => [
                'role' => 'assistant',
                'content' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            ],
        ]],
        'usage' => array_merge([
            'prompt_tokens' => 0,
            'completion_tokens' => 0,
            'total_tokens' => 0,
        ], $usage),
    ]);
}

test('parses a clear expense in Uzbek', function (): void {
    $fake = OpenAI::fake([fakeChatJson([
        'kind' => 'transaction_create',
        'confidence' => 0.92,
        'transaction' => [
            'type' => 'expense',
            'amount_major' => 5_000_000,
            'currency' => 'UZS',
            'category_hint' => 'rent',
            'note' => 'ijara',
            'occurred_on' => null,
        ],
        'clarification' => null,
    ])]);
    app()->instance(ClientContract::class, $fake);

    /** @var IntentClassifier $classifier */
    $classifier = app(IntentClassifier::class);

    $intent = $classifier->classify($this->company, "ijara to'ladim 5 mln so'm", 'uz');

    expect($intent->kind)->toBe(Intent::KIND_TRANSACTION_CREATE)
        ->and($intent->type)->toBe('expense')
        ->and($intent->amountMinor)->toBe(500_000_000)
        ->and($intent->currency)->toBe('UZS')
        ->and($intent->categoryHint)->toBe('rent')
        ->and($intent->confidence)->toBeGreaterThan(0.55);
});

test('parses a query intent', function (): void {
    $fake = OpenAI::fake([fakeChatJson([
        'kind' => 'query',
        'confidence' => 0.88,
        'transaction' => null,
        'clarification' => null,
    ])]);
    app()->instance(ClientContract::class, $fake);

    /** @var IntentClassifier $classifier */
    $classifier = app(IntentClassifier::class);

    $intent = $classifier->classify($this->company, 'bu oy qancha sarfladik?', 'uz');

    expect($intent->isQuery())->toBeTrue()
        ->and($intent->amountMinor)->toBeNull();
});

test('downgrades to unknown when confidence is low', function (): void {
    $fake = OpenAI::fake([fakeChatJson([
        'kind' => 'transaction_create',
        'confidence' => 0.30,
        'transaction' => [
            'type' => 'expense',
            'amount_major' => 100,
            'currency' => 'UZS',
        ],
        'clarification' => 'Qancha summa edi? Aniqroq aytib bera olasizmi?',
    ])]);
    app()->instance(ClientContract::class, $fake);

    /** @var IntentClassifier $classifier */
    $classifier = app(IntentClassifier::class);

    $intent = $classifier->classify($this->company, 'tovar oldim', 'uz');

    expect($intent->kind)->toBe(Intent::KIND_UNKNOWN)
        ->and($intent->needsClarification())->toBeTrue();
});

test('downgrades to unknown when amount is missing', function (): void {
    $fake = OpenAI::fake([fakeChatJson([
        'kind' => 'transaction_create',
        'confidence' => 0.80,
        'transaction' => [
            'type' => 'expense',
            'amount_major' => null,
            'currency' => 'UZS',
        ],
        'clarification' => 'Summani aniqlab bera olasizmi?',
    ])]);
    app()->instance(ClientContract::class, $fake);

    /** @var IntentClassifier $classifier */
    $classifier = app(IntentClassifier::class);

    $intent = $classifier->classify($this->company, 'kecha tovar sotib oldim', 'uz');

    expect($intent->kind)->toBe(Intent::KIND_UNKNOWN)
        ->and($intent->needsClarification())->toBeTrue();
});

test('falls back to company default currency when missing', function (): void {
    $fake = OpenAI::fake([fakeChatJson([
        'kind' => 'transaction_create',
        'confidence' => 0.85,
        'transaction' => [
            'type' => 'income',
            'amount_major' => 200_000,
            'currency' => null,
        ],
        'clarification' => null,
    ])]);
    app()->instance(ClientContract::class, $fake);

    /** @var IntentClassifier $classifier */
    $classifier = app(IntentClassifier::class);

    $intent = $classifier->classify($this->company, 'kassaga 200000 tushdi', 'uz');

    expect($intent->kind)->toBe(Intent::KIND_TRANSACTION_CREATE)
        ->and($intent->currency)->toBe($this->company->default_currency);
});
