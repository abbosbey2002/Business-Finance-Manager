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
        Schema::create('category_translations', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('category_id')
                ->constrained('categories')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            // 'uz' | 'ru' | 'en'.
            $table->string('locale', 5);
            $table->string('name', 160);
            $table->text('description')->nullable();

            $table->timestamps();

            $table->unique(['category_id', 'locale'], 'category_translations_category_locale_unique');
        });

        DB::statement("ALTER TABLE category_translations ADD CONSTRAINT category_translations_locale_check CHECK (locale IN ('uz', 'ru', 'en'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE category_translations DROP CONSTRAINT IF EXISTS category_translations_locale_check');
        Schema::dropIfExists('category_translations');
    }
};
