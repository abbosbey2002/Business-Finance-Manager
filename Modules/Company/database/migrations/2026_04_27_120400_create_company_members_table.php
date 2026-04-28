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
        Schema::create('company_members', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('company_id')
                ->constrained('companies')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            // Roles: 'owner' | 'accountant' | 'staff'.
            $table->string('role', 16);

            // Audit who invited this member, when invited, when accepted.
            $table->foreignId('invited_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->timestamp('invited_at')->nullable();
            $table->timestamp('joined_at')->nullable();

            $table->timestamps();

            $table->unique(['company_id', 'user_id'], 'company_members_company_user_unique');
            $table->index(['user_id', 'role'], 'company_members_user_role_idx');
        });

        DB::statement("ALTER TABLE company_members ADD CONSTRAINT company_members_role_check CHECK (role IN ('owner', 'accountant', 'staff'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE company_members DROP CONSTRAINT IF EXISTS company_members_role_check');
        Schema::dropIfExists('company_members');
    }
};
