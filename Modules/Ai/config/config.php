<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Ai module config
|--------------------------------------------------------------------------
| Static defaults only. Env-driven overrides live in the root config/ai.php
| (so that `php artisan config:cache` works correctly — see Larastan's
| `larastan.noEnvCallsOutsideOfConfig` rule).
|
| To override at runtime, edit `config/ai.php` or set the matching env vars
| listed in `.env.example`.
*/

return [
    'name' => 'Ai',
];
