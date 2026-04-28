<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            // Telegram link — set once the user clicks the deep link from the dashboard.
            $table->string('telegram_id', 64)->nullable()->unique()->after('email');

            // Locale: 'uz' | 'ru' | 'en'. Auto-detected on first bot message; user may override.
            $table->string('language', 5)->default('uz')->after('telegram_id');

            // IANA timezone string. Defaults to Tashkent (matches Uzbek SMB reality).
            $table->string('timezone', 64)->default('Asia/Tashkent')->after('language');

            // Holds the company the user is currently "looking at" in the dashboard.
            // FK is added in a separate migration once the companies table exists.
            $table->unsignedBigInteger('current_company_id')->nullable()->after('timezone');

            $table->index('telegram_id', 'users_telegram_id_index');
            $table->index('current_company_id', 'users_current_company_id_index');
        });

        DB::statement("ALTER TABLE users ADD CONSTRAINT users_language_check CHECK (language IN ('uz', 'ru', 'en'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_language_check');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_telegram_id_index');
            $table->dropIndex('users_current_company_id_index');
            $table->dropColumn(['telegram_id', 'language', 'timezone', 'current_company_id']);
        });
    }
};
