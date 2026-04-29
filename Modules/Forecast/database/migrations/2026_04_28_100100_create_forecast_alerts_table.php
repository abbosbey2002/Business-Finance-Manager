<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Audit log of every threshold-breach alert the daily job emits.
 *
 * Two purposes:
 *   1. Throttle — before sending, the job checks for a recent row to avoid
 *      duplicate alerts within `forecast.alert_throttle_seconds`.
 *   2. History — the dashboard renders past alerts ("you got a 5-day warning
 *      on 2026-04-15; the breach was averted on 2026-04-19 when payment
 *      arrived").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forecast_alerts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('threshold_id')->constrained('forecast_thresholds')->cascadeOnDelete();
            $table->date('breach_date');
            $table->bigInteger('projected_balance_minor');
            $table->bigInteger('threshold_minor');
            $table->string('currency', 3)->default('UZS');
            $table->text('message');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'created_at'], 'forecast_alerts_company_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forecast_alerts');
    }
};
