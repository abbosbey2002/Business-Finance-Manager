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
        Schema::create('transaction_edits', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('transaction_id')
                ->constrained('transactions')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreignId('edited_by_user_id')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            // 'created' | 'updated' | 'deleted' | 'restored'.
            $table->string('action', 16);

            // The diff payload: { field: {old, new} } or initial snapshot for created.
            $table->jsonb('changes');

            $table->string('reason', 255)->nullable();

            // No timestamps() — audit log only ever inserts; we don't need updated_at.
            $table->timestamp('created_at')->useCurrent();

            $table->index(['transaction_id', 'created_at'], 'transaction_edits_tx_created_idx');
        });

        DB::statement("ALTER TABLE transaction_edits ADD CONSTRAINT transaction_edits_action_check CHECK (action IN ('created', 'updated', 'deleted', 'restored'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE transaction_edits DROP CONSTRAINT IF EXISTS transaction_edits_action_check');
        Schema::dropIfExists('transaction_edits');
    }
};
