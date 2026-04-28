<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Models
    |--------------------------------------------------------------------------
    | OpenAI model identifiers used by the Ai module. Falls back to env defaults
    | so a single key change rolls out across the whole pipeline.
    */
    'chat_model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
    'whisper_model' => env('OPENAI_WHISPER_MODEL', 'whisper-1'),

    /*
    |--------------------------------------------------------------------------
    | Per-company daily budget (USD cents)
    |--------------------------------------------------------------------------
    | Hard cap per company per UTC day. When exceeded, BudgetGuard refuses any
    | further OpenAI calls and the bot/dashboard falls back to a friendly
    | "budget reached" message. See ADR-0008.
    */
    'daily_budget_cents' => (int) env('OPENAI_DAILY_BUDGET_CENTS', 200),

    /*
    |--------------------------------------------------------------------------
    | Pricing (USD cents per 1k tokens / per minute)
    |--------------------------------------------------------------------------
    | Used by BudgetGuard to estimate spend. Update when OpenAI pricing changes.
    | Reference values are for gpt-4o-mini + whisper-1 (2026-04).
    */
    'pricing' => [
        'chat_prompt_per_1k' => 0.015,
        'chat_completion_per_1k' => 0.06,
        'whisper_per_minute' => 0.6,
    ],

    /*
    |--------------------------------------------------------------------------
    | Whisper limits
    |--------------------------------------------------------------------------
    */
    'whisper_max_seconds' => (int) env('OPENAI_WHISPER_MAX_SECONDS', 60),
    'whisper_max_bytes' => (int) env('OPENAI_WHISPER_MAX_BYTES', 25 * 1024 * 1024),

    /*
    |--------------------------------------------------------------------------
    | Tool-calling
    |--------------------------------------------------------------------------
    | Hard cap on the number of tool-call rounds the AnswerGenerator will run
    | before giving up. Prevents runaway loops.
    */
    'max_tool_rounds' => (int) env('OPENAI_MAX_TOOL_ROUNDS', 4),
];
