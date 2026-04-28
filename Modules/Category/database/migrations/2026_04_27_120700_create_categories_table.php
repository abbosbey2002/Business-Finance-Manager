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
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();

            // NULL company_id = system default. Non-null = company-specific custom
            // (or copy of a default that the owner has renamed/recolored).
            $table->foreignId('company_id')
                ->nullable()
                ->constrained('companies')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            // Optional self-FK for sub-categories (Phase 6+ may use this).
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('categories')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            // 'income' | 'expense'.
            $table->string('type', 16);

            // The display name in the *system locale*; localized strings live in
            // category_translations. The slug is the stable machine identifier.
            $table->string('name', 120);
            $table->string('slug', 120);

            $table->string('color', 7)->nullable();   // hex like #1F8FFF
            $table->string('icon', 40)->nullable();   // lucide / heroicon name

            $table->boolean('is_system')->default(false);
            $table->boolean('is_archived')->default(false);
            $table->integer('sort_order')->default(0);

            $table->timestamps();
            $table->softDeletes();

            // A slug is unique per (company, type). NULL company_ids share the
            // system-defaults namespace.
            $table->unique(['company_id', 'slug', 'type'], 'categories_company_slug_type_unique');

            // Listing pattern: WHERE company_id = ? AND type = ? AND is_archived = false ORDER BY sort_order.
            $table->index(['company_id', 'type', 'is_archived', 'sort_order'], 'categories_company_type_archived_sort_idx');
        });

        DB::statement("ALTER TABLE categories ADD CONSTRAINT categories_type_check CHECK (type IN ('income', 'expense'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE categories DROP CONSTRAINT IF EXISTS categories_type_check');
        Schema::dropIfExists('categories');
    }
};
