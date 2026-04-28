<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Passwordless sign-in via email or Telegram.
 *
 * A magic link is a single-use, short-lived token. We store the SHA-256 hash
 * (not the raw token) so a database leak does not yield working links. The
 * raw token only lives in the URL we email/Telegram-message to the user.
 *
 * `email` is denormalized so we can issue a link to an email that does not
 * yet have a user account (and create the account on consume). For now we
 * only accept emails that belong to existing users — if no user matches, the
 * controller returns the same generic "check your email" response to avoid
 * email enumeration.
 *
 * `delivery` records HOW the link was delivered, mostly for audit:
 *   - email   — emailed via the project's mailer
 *   - telegram — sent via the bot once Phase 5 lands
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('magic_link_tokens', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->string('email', 254);
            $table->string('token_hash', 64)->unique();
            $table->string('delivery', 16)->default('email');
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();

            $table->index(['email', 'consumed_at']);
            $table->index('expires_at');
        });

        DB::statement(
            'ALTER TABLE magic_link_tokens ADD CONSTRAINT magic_link_tokens_delivery_check '.
            "CHECK (delivery IN ('email', 'telegram'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('magic_link_tokens');
    }
};
