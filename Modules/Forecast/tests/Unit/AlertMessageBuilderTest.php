<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Modules\Forecast\DTOs\Forecast;
use Modules\Forecast\DTOs\ProjectionPoint;
use Modules\Forecast\Services\AlertMessageBuilder;

test('breach renders Uzbek date, summa, threshold', function (): void {
    $now = CarbonImmutable::create(2026, 4, 28);
    $breach = new ProjectionPoint(
        date: $now->addDays(7),
        expectedMinor: 250_000,
        lowMinor: 200_000,
        highMinor: 300_000,
        currency: 'UZS',
    );
    $forecast = new Forecast(
        generatedAt: $now,
        horizonDays: 30,
        startingBalanceMinor: 1_000_000,
        currency: 'UZS',
        points: [$breach],
        recurrences: [],
        breach: $breach,
    );

    $msg = (new AlertMessageBuilder)->breach($forecast, $breach, 500_000, 'uz');

    expect($msg)->toContain('Bashorat')
        ->and($msg)->toContain('2026-05-05')
        ->and($msg)->toContain('7 kun');
});

test('summary celebrates when there is no breach', function (): void {
    $now = CarbonImmutable::create(2026, 4, 28);
    $forecast = new Forecast(
        generatedAt: $now,
        horizonDays: 30,
        startingBalanceMinor: 5_000_000,
        currency: 'UZS',
        points: [
            new ProjectionPoint($now, 5_000_000, 5_000_000, 5_000_000, 'UZS'),
            new ProjectionPoint($now->addDays(30), 6_000_000, 5_500_000, 6_500_000, 'UZS'),
        ],
        recurrences: [],
        breach: null,
    );

    $msg = (new AlertMessageBuilder)->summary($forecast, 1_000_000, 'uz');

    expect($msg)->toContain('30 kunlik')
        ->and($msg)->toContain('✅');
});
