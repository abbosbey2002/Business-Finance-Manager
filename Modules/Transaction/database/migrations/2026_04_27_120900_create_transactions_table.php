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
        Schema::create('transactions', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('company_id')
                ->constrained('companies')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            // Restrict on delete: a category that has transactions cannot be hard
            // deleted — archive instead. This protects historical reports.
            $table->foreignId('category_id')
                ->constrained('categories')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreignId('created_by_user_id')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            // 'income' | 'expense'.
            $table->string('type', 16);

            // Money — see ADR-0005 / ADR-0006.
            $table->bigInteger('amount_minor');
            $table->char('currency', 3)->default('UZS');

            // Optional original-currency snapshot.
            $table->bigInteger('original_amount_minor')->nullable();
            $table->char('original_currency', 3)->nullable();
            $table->decimal('fx_rate', 18, 6)->nullable();

            $table->date('occurred_on');
            $table->text('note')->nullable();

            // Where did this transaction come from? Drives UI affordances.
            $table->string('source', 16)->default('dashboard');
            $table->jsonb('source_meta')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'occurred_on'], 'transactions_company_occurred_idx');
            $table->index(['company_id', 'type', 'occurred_on'], 'transactions_company_type_occurred_idx');
            $table->index(['company_id', 'category_id', 'occurred_on'], 'transactions_company_category_occurred_idx');
        });

        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_type_check CHECK (type IN ('income', 'expense'))");
        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_source_check CHECK (source IN ('bot', 'dashboard', 'import'))");
        DB::statement('ALTER TABLE transactions ADD CONSTRAINT transactions_amount_positive CHECK (amount_minor > 0)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE transactions DROP CONSTRAINT IF EXISTS transactions_type_check');
        DB::statement('ALTER TABLE transactions DROP CONSTRAINT IF EXISTS transactions_source_check');
        DB::statement('ALTER TABLE transactions DROP CONSTRAINT IF EXISTS transactions_amount_positive');
        Schema::dropIfExists('transactions');
    }
};
