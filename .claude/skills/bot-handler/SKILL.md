---
name: bot-handler
description: Add a new Telegram bot intent or command handler in Modules/Bot following the project's queued-only, never-silent-fail conventions. Trigger when adding bot commands (/report, /undo), new conversational flows, new intent classifications, or fixing bot behavior on ambiguous input.
---

# Add a Telegram bot handler

The bot is the most error-prone surface of this product because user input is messy: voice notes in Uzbek, mixed languages, abbreviations ("50k"), missing context. The conventions below exist so the bot **never silently saves wrong data and never crashes on ambiguous input**.

## Architecture recap (read this first)

Every Telegram update goes through a strict pipeline:

```
Telegram → POST /bot/webhook (Modules\Bot\Http\Controllers\WebhookController)
   1. Verify secret token (X-Telegram-Bot-Api-Secret-Token header)
   2. Persist raw update to telegram_messages (jsonb column)
   3. Dispatch ProcessTelegramMessage job
   4. Respond 200 OK in <100ms

ProcessTelegramMessage (Modules\Bot\Jobs)
   ├─ Resolve company + user from chat_id (or trigger /start link flow)
   ├─ Branch: voice → Whisper → text; text → text
   ├─ IntentClassifier (Modules\Ai\OpenAi\IntentClassifier)
   │     returns { intent, confidence, slots }
   └─ Dispatch to Handler keyed on intent
```

Handlers live in `Modules/Bot/Handlers/` and implement `IntentHandler`:

```php
namespace Modules\Bot\Handlers;

interface IntentHandler
{
    public static function intent(): string;     // 'log_expense', 'log_income', 'query_total', 'undo', etc.
    public function handle(BotContext $ctx, IntentResult $intent): void;
}
```

`BotContext` carries `User`, `Company`, `chatId`, `locale`, and a `Replier` to send messages back.

## Hard rules

1. **Never reply synchronously from the webhook.** Always queue. ADR-0007.
2. **Never call OpenAI from inside a controller.** Always queue.
3. **Never silently save when confidence is below threshold.** Default threshold: `0.75`. Below that, ask a follow-up.
4. **Never crash on missing slots.** If the LLM returns `{intent: "log_expense", amount: null}`, the handler must reply with a clarifying question, not throw.
5. **Every reply is locale-aware.** Translate via `__('bot.message_key', [], $ctx->locale)`.
6. **Every state-mutating action persists an entry in the audit log.** For transactions, use `transaction_edits` (see migration-safe skill).
7. **Every reply uses formatted money** — `Money::from(50000_00, 'UZS')->format($ctx->locale)` → `"50 000 so'm"`.
8. **Inline keyboards for every confirm/cancel/edit** — don't make the user type "yes/no".

## Steps to add a new intent

### 1. Define the intent in the classifier schema

Edit `Modules/Ai/OpenAi/IntentClassifier.php` — add the intent to the JSON schema given to GPT:

```json
{
  "intent": {
    "type": "string",
    "enum": ["log_income", "log_expense", "query_total", "undo", "delete_last", "your_new_intent"]
  },
  "slots": { ... }
}
```

Add at least 3 example phrases per intent into the system prompt — Uzbek, Russian, and English variants.

### 2. Create the handler

```php
// Modules/Bot/Handlers/YourIntentHandler.php
namespace Modules\Bot\Handlers;

use Modules\Bot\Support\BotContext;
use Modules\Bot\Support\IntentResult;

final class YourIntentHandler implements IntentHandler
{
    public static function intent(): string
    {
        return 'your_new_intent';
    }

    public function handle(BotContext $ctx, IntentResult $intent): void
    {
        // 1. Validate slots — if a required slot is missing, ask follow-up:
        if (! $intent->hasSlot('amount')) {
            $ctx->replier->ask($ctx, 'bot.followup.missing_amount');
            $ctx->state()->awaiting('amount', resumeIntent: 'your_new_intent', slots: $intent->slots());
            return;
        }

        // 2. If confidence is low, propose-confirm pattern:
        if ($intent->confidence < 0.75) {
            $ctx->replier->confirm(
                $ctx,
                'bot.confirm.your_intent',
                payload: ['amount' => $intent->slot('amount'), ...],
            );
            return;
        }

        // 3. Do the work via a Service contract — never poke models directly:
        $service = app(\Modules\Transaction\Services\Contracts\TransactionService::class);
        $result = $service->log(/* ... */);

        // 4. Reply with formatted confirmation + inline keyboard for undo/edit:
        $ctx->replier->confirmation($ctx, $result, withActions: ['undo', 'edit']);
    }
}
```

### 3. Register the handler

Add to `Modules/Bot/Providers/BotServiceProvider.php`:

```php
$this->app->tag([
    \Modules\Bot\Handlers\LogIncomeHandler::class,
    \Modules\Bot\Handlers\LogExpenseHandler::class,
    \Modules\Bot\Handlers\YourIntentHandler::class,        // ← new
], 'bot.intent_handlers');
```

The `IntentDispatcher` resolves all tagged handlers and routes by `intent()` key.

### 4. Add reply translations

Translate in three languages — at minimum:

```
Modules/Bot/Resources/lang/uz/bot.php
Modules/Bot/Resources/lang/ru/bot.php
Modules/Bot/Resources/lang/en/bot.php
```

Keys are nested by intent: `bot.your_intent.confirmed`, `bot.your_intent.followup_missing_amount`, `bot.your_intent.confirm_prompt`.

### 5. Test with a fake LLM

Tests for handlers MUST mock `IntentClassifier` — do not hit OpenAI in tests. Pattern:

```php
test('logs an expense from a clean voice message', function () {
    fakeIntent('log_expense', confidence: 0.92, slots: [
        'amount_minor' => 50000_00,
        'category' => 'Logistika',
        'note' => null,
    ]);

    $this->postWebhook(voiceMessage('test-fixtures/voice/clean-50k-logistika.ogg'));

    expect(Transaction::count())->toBe(1)
        ->and(Transaction::first())->amount_minor->toBe(50000_00);

    Telegram::assertReplied(stringContaining: '50 000 so\'m'); // formatted
});

test('asks a follow-up when category is missing and confidence is high', function () {
    fakeIntent('log_expense', confidence: 0.91, slots: ['amount_minor' => 50000_00]);
    $this->postWebhook(textMessage('50000 oldim'));
    expect(Transaction::count())->toBe(0);
    Telegram::assertReplied(stringContaining: 'kategoriya'); // localized
});

test('proposes a confirm when confidence is below threshold', function () {
    fakeIntent('log_expense', confidence: 0.62, slots: [/* full */]);
    $this->postWebhook(textMessage('50k'));
    expect(Transaction::count())->toBe(0);
    Telegram::assertRepliedWithInlineKeyboard(['confirm', 'cancel']);
});
```

Required test cases for any new handler:
- happy path
- missing required slot → follow-up
- low confidence → confirm prompt
- user belongs to no company → onboarding redirect
- queue retry doesn't double-write (idempotency)

## State machine

For multi-turn flows (asking for missing slots, confirming), the conversation state lives in Redis keyed by `bot:state:{chat_id}` with a TTL of 10 minutes. Use `BotContext::state()` — never write directly to the cache.

States:
- `idle`
- `awaiting:{slot_name}` — waiting for the user to fill a slot
- `confirming:{intent}` — waiting for ✅/❌ on a proposed action

When a user sends a message, the dispatcher first checks state. If `awaiting`, it merges the new message into the resume payload before classifying.

## Idempotency

Telegram retries webhooks on non-2xx. Even though we 200 immediately, the queue job can fail mid-way and re-run. Every handler must be idempotent on `update_id`:

```php
if (TelegramMessage::where('update_id', $update->id)->where('processed_at', '!=', null)->exists()) {
    return; // already processed
}
```

## Don't do this

- ❌ Reply via `Telegram::sendMessage(...)` directly from a controller — always go through `Replier` so logging, locale, and dispatch tracking work.
- ❌ Hard-code Uzbek strings in PHP — always use the translation files.
- ❌ Trust the LLM's `amount` slot blindly — coerce through `Money::parse()` which understands "50k", "50 ming", "50.000", "50,000".
- ❌ Save a transaction without a category. If the user didn't specify, ASK — do not pick "Boshqa" automatically. (Optional: offer "Boshqa" as one inline-keyboard option among the user's recent categories.)
- ❌ Process voice messages > 60 seconds without warning the user about cost (per ADR risk R1).
