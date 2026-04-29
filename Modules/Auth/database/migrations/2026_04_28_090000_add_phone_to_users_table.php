<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Adds the phone number used by the Telegram bot to identify staff:
 *
 *   - Stored in international E.164 form (`+998XXXXXXXXX`), no spaces.
 *   - Unique because we authenticate Telegram users by matching the contact-share
 *     payload against this column.
 *   - Nullable so dashboard-only users (without bot access) are still legal.
 *
 * The pre-existing `telegram_id` column already holds the Telegram numeric
 * chat id (varchar 64) once the user links their account, so no second column
 * is needed for that side of the link.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone', 20)->nullable()->unique()->after('email');
            $table->index('phone', 'users_phone_index');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_phone_index');
            $table->dropUnique('users_phone_unique');
            $table->dropColumn('phone');
        });
    }
};
