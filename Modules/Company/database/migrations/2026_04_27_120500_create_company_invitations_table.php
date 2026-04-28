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
        Schema::create('company_invitations', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('company_id')
                ->constrained('companies')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            // RFC 5321 max practical email length is 254 chars.
            $table->string('email', 254);
            $table->string('role', 16);

            $table->string('token', 64)->unique();

            $table->foreignId('invited_by_user_id')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();

            $table->timestamps();

            $table->index(['company_id', 'email'], 'company_invitations_company_email_idx');
        });

        DB::statement("ALTER TABLE company_invitations ADD CONSTRAINT company_invitations_role_check CHECK (role IN ('owner', 'accountant', 'staff'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE company_invitations DROP CONSTRAINT IF EXISTS company_invitations_role_check');
        Schema::dropIfExists('company_invitations');
    }
};
