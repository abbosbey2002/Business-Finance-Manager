<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `two_factor_enabled` lets a user opt into Telegram-2FA. We keep it as a
 * separate column (not derived from `telegram_id IS NOT NULL`) because a
 * user might link Telegram for the bot UX without wanting a second factor on
 * dashboard logins.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('two_factor_enabled')->default(false)->after('telegram_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('two_factor_enabled');
        });
    }
};
