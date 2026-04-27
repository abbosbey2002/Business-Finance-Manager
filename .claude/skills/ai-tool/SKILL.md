---
name: ai-tool
description: Add a new tool-callable function the LLM can invoke during financial Q&A. Trigger when the bot needs to answer a new kind of question ("show top 5 expense categories", "compare this quarter vs last quarter", "find transactions over X amount"), or when the user asks to extend the AI's analytical capabilities.
---

# Add a new LLM tool (Q&A function)

Per ADR-0008, the LLM **never produces numbers from its own reasoning**. When the user asks "Bu oy qancha sarfladik?", the LLM does not estimate — it **calls a tool** that runs deterministic SQL through `Modules\Analytics`. This skill is how you add a new tool.

## Architecture recap

```
User question → IntentClassifier returns intent='query' →
   AnswerGenerator.run(question, context):
      1. Sends question + tool schemas to GPT
      2. GPT replies with one or more tool_calls
      3. We execute each tool against Analytics
      4. Send the tool results back to GPT
      5. GPT writes a natural-language answer using ONLY the returned numbers
```

Every tool lives in `Modules/Ai/Tools/` and implements:

```php
namespace Modules\Ai\Tools;

interface AiTool
{
    public static function name(): string;
    public static function schema(): array;            // OpenAI function schema
    public function execute(ToolContext $ctx, array $args): ToolResult;
}
```

`ToolContext` carries the authenticated `Company` so every query is automatically scoped — the LLM cannot leak across tenants.

## Hard rules

1. **Tools never accept a `company_id` argument.** Tenancy comes from `ToolContext`, not from the LLM.
2. **Tools never return free-form prose.** They return structured `ToolResult` (numbers, lists, breakdowns) — the LLM does the wording.
3. **Tools execute in <500ms.** Use indexed queries; pre-aggregated tables for hot paths.
4. **Tools are pure reads.** A tool MUST NOT mutate state. Mutations happen via Handlers (see `bot-handler` skill).
5. **Tools validate args strictly.** Use a Form Request style validator; reject unknown enums; clamp date ranges to a max window (e.g. 5 years).
6. **Tools return ISO-formatted dates and minor-unit money amounts.** Formatting is the LLM's responsibility (or the dashboard's).
7. **Every tool has a Pest test that asserts the SQL it produces.** No silent N+1.

## Steps

### 1. Define the tool

Example: `BreakdownByCategoryTool` — "Show me expenses by category for a period".

```php
// Modules/Ai/Tools/BreakdownByCategoryTool.php
namespace Modules\Ai\Tools;

use Modules\Analytics\Services\Contracts\BreakdownService;

final class BreakdownByCategoryTool implements AiTool
{
    public function __construct(private BreakdownService $breakdowns) {}

    public static function name(): string
    {
        return 'breakdown_by_category';
    }

    public static function schema(): array
    {
        return [
            'name' => self::name(),
            'description' => 'Returns total amount per category for a given type (income or expense) within a date range.',
            'parameters' => [
                'type' => 'object',
                'properties' => [
                    'type' => [
                        'type' => 'string',
                        'enum' => ['income', 'expense'],
                        'description' => 'Whether to break down income or expense.',
                    ],
                    'from' => [
                        'type' => 'string',
                        'format' => 'date',
                        'description' => 'Inclusive start date in YYYY-MM-DD.',
                    ],
                    'to' => [
                        'type' => 'string',
                        'format' => 'date',
                        'description' => 'Inclusive end date in YYYY-MM-DD.',
                    ],
                    'limit' => [
                        'type' => 'integer',
                        'minimum' => 1,
                        'maximum' => 50,
                        'default' => 10,
                    ],
                ],
                'required' => ['type', 'from', 'to'],
            ],
        ];
    }

    public function execute(ToolContext $ctx, array $args): ToolResult
    {
        $args = ToolArgs::validate($args, [
            'type' => ['required', 'in:income,expense'],
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'limit' => ['integer', 'min:1', 'max:50'],
        ]);

        $rows = $this->breakdowns->byCategory(
            company: $ctx->company,
            type: $args['type'],
            from: $args['from'],
            to: $args['to'],
            limit: $args['limit'] ?? 10,
        );

        return ToolResult::success([
            'currency' => 'UZS',
            'period' => ['from' => $args['from'], 'to' => $args['to']],
            'rows' => $rows->map(fn ($r) => [
                'category' => $r->category_name,
                'amount_minor' => $r->total_minor,
                'transactions_count' => $r->count,
            ])->all(),
        ]);
    }
}
```

### 2. Register the tool

Tag it so `AnswerGenerator` discovers it:

```php
// Modules/Ai/Providers/AiServiceProvider.php
$this->app->tag([
    \Modules\Ai\Tools\GetTotalTool::class,
    \Modules\Ai\Tools\ListTransactionsTool::class,
    \Modules\Ai\Tools\BreakdownByCategoryTool::class,        // ← new
    \Modules\Ai\Tools\ComparePeriodsTool::class,
], 'ai.tools');
```

### 3. Add the SQL query in Analytics — NEVER in the tool

The tool is a thin adapter. The actual aggregation lives in the `Analytics` module's service so the dashboard can use the exact same query:

```php
// Modules/Analytics/Services/BreakdownService.php
public function byCategory(Company $company, string $type, string $from, string $to, int $limit): Collection
{
    return DB::table('transactions')
        ->join('categories', 'categories.id', '=', 'transactions.category_id')
        ->where('transactions.company_id', $company->id)
        ->where('transactions.type', $type)
        ->whereBetween('transactions.occurred_on', [$from, $to])
        ->whereNull('transactions.deleted_at')
        ->groupBy('categories.id', 'categories.name')
        ->select([
            'categories.name as category_name',
            DB::raw('SUM(transactions.amount_minor) as total_minor'),
            DB::raw('COUNT(*) as count'),
        ])
        ->orderByDesc('total_minor')
        ->limit($limit)
        ->get();
}
```

The query relies on the index `(company_id, type, occurred_on)` from `migration-safe`. If you add a new filter (e.g. `counterparty`), add a matching index.

### 4. Update the AnswerGenerator system prompt

The prompt tells GPT what tools exist and how to choose. Append a one-liner:

```
- breakdown_by_category — call this when the user asks "where did money go", "by category", "top expenses", etc.
```

### 5. Test

```php
test('breakdown tool returns top categories with correct totals', function () {
    $company = Company::factory()->create();
    $logistics = Category::factory()->expense('Logistika')->for($company)->create();
    $rent = Category::factory()->expense('Ijara')->for($company)->create();

    Transaction::factory()->count(3)->expense()->for($company)->for($logistics)
        ->state(['amount_minor' => 100_000_00, 'occurred_on' => '2026-04-15'])->create();

    Transaction::factory()->expense()->for($company)->for($rent)
        ->state(['amount_minor' => 5_000_000_00, 'occurred_on' => '2026-04-10'])->create();

    $tool = app(BreakdownByCategoryTool::class);
    $ctx = new ToolContext(company: $company);

    $result = $tool->execute($ctx, [
        'type' => 'expense',
        'from' => '2026-04-01',
        'to' => '2026-04-30',
    ]);

    expect($result->data['rows'])->toHaveCount(2)
        ->and($result->data['rows'][0]['category'])->toBe('Ijara')        // largest first
        ->and($result->data['rows'][0]['amount_minor'])->toBe(5_000_000_00);
});

test('breakdown tool respects company tenancy', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();
    Transaction::factory()->expense()->for($companyB)->create(['amount_minor' => 999_00]);

    $tool = app(BreakdownByCategoryTool::class);
    $result = $tool->execute(
        new ToolContext(company: $companyA),
        ['type' => 'expense', 'from' => '2020-01-01', 'to' => '2030-12-31'],
    );
    expect($result->data['rows'])->toBeEmpty();
});

test('breakdown tool rejects invalid type', function () {
    $tool = app(BreakdownByCategoryTool::class);
    expect(fn () => $tool->execute(new ToolContext(company: Company::factory()->create()), [
        'type' => 'transfer',
        'from' => '2026-01-01',
        'to' => '2026-12-31',
    ]))->toThrow(ToolValidationException::class);
});
```

### 6. End-to-end test with mocked GPT

Add a feature test asserting the full Q&A loop:

```php
test('answers "top expenses this month" with real numbers', function () {
    seedDemoCompanyWithExpenses();
    fakeOpenAiAnswerFlow([
        'tool_call' => ['name' => 'breakdown_by_category', 'args' => [/* ... */]],
        'final_answer' => 'Bu oy eng ko\'p Ijaraga sarfladik: 5 000 000 so\'m.',
    ]);

    $reply = app(AnswerGenerator::class)->run('Bu oy nimaga ko\'p sarfladik?', $ctx);

    expect($reply->text)->toContain('5 000 000');
});
```

## Don't do this

- ❌ Let the LLM generate the answer text WITHOUT calling a tool. If GPT replies without tool_calls for a numeric question, treat it as an error and ask for clarification.
- ❌ Pass `company_id` as a tool parameter. The LLM must not be able to set it.
- ❌ Add a tool that accepts a free-text SQL fragment (`order_by_clause`, etc). Always typed enums.
- ❌ Format money inside the tool. Return `amount_minor` + `currency`; let the consumer format.
- ❌ Cache tool results without invalidation. If you add caching, key it by `(company_id, args_hash)` and invalidate on transaction insert/update/delete.
