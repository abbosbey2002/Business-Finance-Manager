<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Recurring detection
    |--------------------------------------------------------------------------
    | Window the detector looks back into. Anything older is considered noise.
    */
    'lookback_days' => (int) env('FORECAST_LOOKBACK_DAYS', 90),

    /*
    |--------------------------------------------------------------------------
    | Default projection horizon
    |--------------------------------------------------------------------------
    | How far ahead we project when the company hasn't set its own preference.
    */
    'horizon_days' => (int) env('FORECAST_HORIZON_DAYS', 30),

    /*
    |--------------------------------------------------------------------------
    | Default minimum-balance alert threshold (UZS minor units)
    |--------------------------------------------------------------------------
    | Used as the seed value for forecast_thresholds.min_balance_minor when
    | a company hasn't set its own. 0 = alert when balance dips below zero.
    */
    'default_min_balance_minor' => (int) env('FORECAST_DEFAULT_MIN_BALANCE_MINOR', 0),

    /*
    |--------------------------------------------------------------------------
    | Notification lead-time (days)
    |--------------------------------------------------------------------------
    | We only alert when the breach is within this number of days from today.
    | E.g. 14 = "warn me when projection drops below threshold within 2 weeks".
    */
    'notify_within_days' => (int) env('FORECAST_NOTIFY_WITHIN_DAYS', 14),

    /*
    |--------------------------------------------------------------------------
    | Alert throttle (seconds)
    |--------------------------------------------------------------------------
    | Don't re-send the same threshold-breach alert more often than this. The
    | breach has to actually move further into the future to re-trigger.
    */
    'alert_throttle_seconds' => (int) env('FORECAST_ALERT_THROTTLE_SECONDS', 24 * 60 * 60),

    /*
    |--------------------------------------------------------------------------
    | Confidence-band width
    |--------------------------------------------------------------------------
    | Half-width of the projection band as a fraction of the cumulative
    | recurring delta. 0.20 = ±20% high/low envelope.
    */
    'confidence_band' => (float) env('FORECAST_CONFIDENCE_BAND', 0.20),
];
