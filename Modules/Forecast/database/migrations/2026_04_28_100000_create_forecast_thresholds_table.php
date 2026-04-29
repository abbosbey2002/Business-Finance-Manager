<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Per-company "minimum balance" threshold the forecasting job watches for.
 *
 * One row per company. `min_balance_minor` is the value below which we want
 * to be alerted; `notify_within_days` is the lead-time window — we only fire
 * if the breach is projected to happen within this many days.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forecast_thresholds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->bigInteger('min_balance_minor')->default(0);
            $table->unsignedSmallInteger('horizon_days')->default(30);
            $table->unsignedSmallInteger('notify_within_days')->default(14);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique('company_id', 'forecast_thresholds_company_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forecast_thresholds');
    }
};
