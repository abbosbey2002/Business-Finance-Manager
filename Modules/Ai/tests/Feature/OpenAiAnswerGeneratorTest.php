<?php

declare(strict_types=1);

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Ai\Exceptions\AnswerGenerationFailed;
use Modules\Ai\Services\Contracts\AnswerGenerator;
use Modules\Category\Models\Category;
use Modules\Category\Services\Contracts\CategoryService;
use Modules\Company\Services\Contracts\CompanyService;
use Modules\Transaction\Models\Transaction;
use OpenAI\Contracts\ClientContract;
use OpenAI\Laravel\Facades\OpenAI;
use OpenAI\Responses\Chat\CreateResponse;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var CompanyService $companies */
    $companies = app(CompanyService::class);
    app(CategoryService::class)->seedSystemDefaults();

    $this->owner = User::factory()->create();
    $this->company = $companies->createForOwner($this->owner, 'Acme');
    $this->category = Category::query()->withoutGlobalScopes()
        ->where('type', Category::TYPE_EXPENSE)->whereNull('company_id')->first();
});

function fakeToolCallResponse(string $toolName, array $arguments, string $callId = 'call_1'): CreateResponse
{
    return CreateResponse::fake([
        'choices' => [[
            'index' => 0,
            'finish_reason' => 'tool_calls',
            'message' => [
                'role' => 'assistant',
                'content' => null,
                'tool_calls' => [[
                    'id' => $callId,
                    'type' => 'function',
                    'function' => [
                        'name' => $toolName,
                        'arguments' => json_encode($arguments, JSON_THROW_ON_ERROR),
                    ],
                ]],
            ],
        ]],
        'usage' => ['prompt_tokens' => 200, 'completion_tokens' => 40, 'total_tokens' => 240],
    ]);
}

function fakeFinalResponse(string $text): CreateResponse
{
    return CreateResponse::fake([
        'choices' => [[
            'index' => 0,
            'finish_reason' => 'stop',
            'message' => [
                'role' => 'assistant',
                'content' => $text,
            ],
        ]],
        'usage' => ['prompt_tokens' => 250, 'completion_tokens' => 25, 'total_tokens' => 275],
    ]);
}

test('answers a "how much did we spend" question via get_total', function (): void {
    Transaction::factory()->expense()->forCompany($this->company)
        ->inCategory($this->category)->create([
            'created_by_user_id' => $this->owner->id,
            'amount_minor' => 1_500_000,
            'occurred_on' => CarbonImmutable::now()->toDateString(),
        ]);

    $fake = OpenAI::fake([
        fakeToolCallResponse('get_total', ['type' => 'expense', 'period' => 'this_month']),
        fakeFinalResponse('Bu oy 15 000 UZS sarflandi.'),
    ]);
    app()->instance(ClientContract::class, $fake);

    /** @var AnswerGenerator $generator */
    $generator = app(AnswerGenerator::class);

    $answer = $generator->answer($this->company, 'bu oy qancha sarfladik?', 'uz');

    expect($answer->text)->toContain('15 000')
        ->and($answer->toolCalls)->toHaveCount(1)
        ->and($answer->toolCalls[0]['name'])->toBe('get_total')
        ->and($answer->toolCalls[0]['result']['total_minor'])->toBe(1_500_000)
        ->and($answer->promptTokens)->toBe(450)
        ->and($answer->completionTokens)->toBe(65);
});

test('handles a multi-tool round (breakdown then list)', function (): void {
    Transaction::factory()->expense()->forCompany($this->company)
        ->inCategory($this->category)->count(2)->create([
            'created_by_user_id' => $this->owner->id,
            'amount_minor' => 200_000,
            'occurred_on' => CarbonImmutable::now()->toDateString(),
        ]);

    $fake = OpenAI::fake([
        fakeToolCallResponse('breakdown_by_category', ['period' => 'this_month', 'type' => 'expense'], 'call_1'),
        fakeToolCallResponse('list_transactions', ['period' => 'this_month', 'limit' => 3], 'call_2'),
        fakeFinalResponse('Eng ko\'p harajat o\'sha kategoriyaga to\'g\'ri keldi.'),
    ]);
    app()->instance(ClientContract::class, $fake);

    /** @var AnswerGenerator $generator */
    $generator = app(AnswerGenerator::class);

    $answer = $generator->answer($this->company, 'qaysi kategoriyaga ko\'p ketdi?', 'uz');

    expect($answer->toolCalls)->toHaveCount(2)
        ->and($answer->toolCalls[0]['name'])->toBe('breakdown_by_category')
        ->and($answer->toolCalls[1]['name'])->toBe('list_transactions');
});

test('throws when the tool loop exceeds max rounds', function (): void {
    config()->set('ai.max_tool_rounds', 2);
    app()->forgetInstance(AnswerGenerator::class);

    $fake = OpenAI::fake([
        fakeToolCallResponse('get_total', ['type' => 'expense', 'period' => 'this_month'], 'call_1'),
        fakeToolCallResponse('get_total', ['type' => 'income', 'period' => 'this_month'], 'call_2'),
    ]);
    app()->instance(ClientContract::class, $fake);

    /** @var AnswerGenerator $generator */
    $generator = app(AnswerGenerator::class);

    $generator->answer($this->company, 'sumalovat', 'uz');
})->throws(AnswerGenerationFailed::class);

test('records every tool call in the answer for auditability', function (): void {
    $fake = OpenAI::fake([
        fakeToolCallResponse('get_total', ['type' => 'income', 'period' => 'this_month']),
        fakeFinalResponse('0 UZS.'),
    ]);
    app()->instance(ClientContract::class, $fake);

    /** @var AnswerGenerator $generator */
    $generator = app(AnswerGenerator::class);

    $answer = $generator->answer($this->company, 'bu oy daromad qancha?', 'uz');

    expect($answer->toolCalls[0]['arguments'])->toMatchArray([
        'type' => 'income',
        'period' => 'this_month',
    ]);
});
