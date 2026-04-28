<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table): void {
            $table->id();

            $table->string('name', 160);
            $table->string('slug', 80)->unique();

            // Reporting currency. Defaults to UZS — see ADR-0005.
            $table->char('default_currency', 3)->default('UZS');

            // IANA tz used to render dates and to bucket "this month" boundaries.
            $table->string('timezone', 64)->default('Asia/Tashkent');

            // Free-form per-company settings (forecast threshold, OpenAI BYOK, etc.).
            $table->jsonb('settings')->nullable();

            // The user who created the company. Restrict deletion: deleting a user
            // who created a company is unusual and should require explicit transfer.
            $table->foreignId('created_by_user_id')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->timestamps();
            $table->softDeletes();

            $table->index('slug', 'companies_slug_index');
            $table->index('created_by_user_id', 'companies_created_by_user_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
