<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Telegram-delivered two-factor confirmation codes.
 *
 * The 6-digit code is hashed (bcrypt) before storage so a DB leak does not
 * yield usable codes. `attempts` is checked on each verify; >= 5 wrong tries
 * locks the code (the user has to request a fresh one). Codes expire in
 * 5 minutes.
 *
 * `purpose` lets us issue codes for things other than login down the road
 * (e.g. confirming a destructive action, unlinking Telegram). Today only
 * 'login' is used; the CHECK constraint makes that explicit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('two_factor_codes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->string('code_hash', 60); // bcrypt
            $table->string('purpose', 40)->default('login');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'purpose', 'consumed_at']);
            $table->index('expires_at');
        });

        DB::statement(
            'ALTER TABLE two_factor_codes ADD CONSTRAINT two_factor_codes_purpose_check '.
            "CHECK (purpose IN ('login', 'sensitive_action'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('two_factor_codes');
    }
};
