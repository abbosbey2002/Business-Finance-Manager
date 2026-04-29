<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Bot identity
    |--------------------------------------------------------------------------
    | Token issued by @BotFather. The webhook URL we set with Telegram is
    | derived from APP_URL + the secret path below — never share the path with
    | end users.
    */
    'token' => env('TELEGRAM_BOT_TOKEN'),
    'webhook_url' => env('TELEGRAM_WEBHOOK_URL'),

    /*
    |--------------------------------------------------------------------------
    | Webhook secret path
    |--------------------------------------------------------------------------
    | We expose the webhook at /telegram/webhook/{secret}. Telegram is the only
    | party that should know this value. Defaults to a hash of the bot token
    | so every project gets a stable but non-guessable path even without
    | configuring it explicitly.
    */
    'webhook_secret' => (string) env('TELEGRAM_WEBHOOK_SECRET') !== ''
        ? (string) env('TELEGRAM_WEBHOOK_SECRET')
        : hash('sha256', (string) env('TELEGRAM_BOT_TOKEN')),

    /*
    |--------------------------------------------------------------------------
    | Conversation state TTL (seconds)
    |--------------------------------------------------------------------------
    | A pending transaction (e.g. "you said 5 mln, confirm?") is held in cache
    | for this long before it is silently dropped.
    */
    'state_ttl' => (int) env('TELEGRAM_STATE_TTL', 30 * 60),

    /*
    |--------------------------------------------------------------------------
    | Voice / photo limits
    |--------------------------------------------------------------------------
    */
    'voice_max_seconds' => (int) env('TELEGRAM_VOICE_MAX_SECONDS', 60),
    'photo_max_bytes' => (int) env('TELEGRAM_PHOTO_MAX_BYTES', 5 * 1024 * 1024),

    /*
    |--------------------------------------------------------------------------
    | Local file storage for downloaded media
    |--------------------------------------------------------------------------
    | We download voice notes / photos to a temp dir, transcribe, then drop.
    | Set to a directory writable by the queue worker.
    */
    'media_disk' => env('TELEGRAM_MEDIA_DISK', 'local'),
    'media_dir' => env('TELEGRAM_MEDIA_DIR', 'telegram'),
];
