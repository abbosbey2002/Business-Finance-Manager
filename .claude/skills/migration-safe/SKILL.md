---
name: migration-safe
description: Write a Laravel 12 migration that follows this project's strict database conventions (BIGINT money, FK indexes, working down(), PostgreSQL idioms). Trigger when adding/modifying tables, adding columns, changing indexes, or whenever the user asks for a migration.
---

# Write a safe, reversible migration

The project's database conventions are strict and non-negotiable — they're encoded in `docs/DECISIONS.md` and `docs/DB_SCHEMA.md`. This skill encodes them as a checklist so you don't drift.

## Hard rules (do not violate)

1. **Money is `BIGINT amount_minor`** — value × 100 (UZS in tiyin). NEVER `decimal`, NEVER `float`, NEVER `double`. (ADR-0006)
2. **Primary key:** `$table->id()` (bigint unsigned auto-increment). UUIDs only when the column is exposed publicly (e.g. share-tokens).
3. **Timestamps:** `$table->timestamps()` on every entity table. Soft deletes (`$table->softDeletes()`) where the spec implies a delete should be reversible.
4. **Foreign keys:** every `*_id` column must have:
   - a real FK constraint with explicit `onDelete()` and `onUpdate()`
   - an index (Laravel's `foreignId()->constrained()` adds one automatically — verify)
5. **Status enums:** use `string` columns with a CHECK constraint via raw SQL. Never `$table->enum()` — PostgreSQL ENUMs are a maintenance trap.
6. **Phone numbers:** `varchar(20)`, store in international format `+998XXXXXXXXX` (no spaces in storage).
7. **Booleans:** explicit default. `$table->boolean('is_active')->default(false);`
8. **Money columns ALWAYS pair with currency:** `amount_minor` (bigint) + `currency` (char(3), default 'UZS').
9. **Every migration has a working `down()`** — test it: `php artisan migrate:rollback --step=1` then `php artisan migrate`.
10. **Indexes:** every column that appears in a WHERE, ORDER BY, or JOIN gets an index. Composite indexes when queries filter on multiple columns together.
11. **`$fillable` not `$guarded`** — defined on the model, not the migration, but the rule is here for reference.
12. **One concern per migration.** Adding two unrelated tables = two migrations. Renaming a column AND adding an index = two migrations.
13. **Migration filenames** describe the change in present tense: `2026_04_28_120000_create_transactions_table.php`, `2026_04_28_130000_add_currency_to_transactions_table.php`.

## Module migrations location

Migrations live under `Modules/{Name}/Database/Migrations/`, NOT `database/migrations/`. The module's ServiceProvider auto-discovers them.

## Template — create table

```php
<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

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

            $table->foreignId('category_id')
                ->constrained('categories')
                ->restrictOnDelete()        // category in use should not be hard-deleted
                ->cascadeOnUpdate();

            $table->foreignId('created_by_user_id')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            // type: 'income' | 'expense' — enforced by CHECK
            $table->string('type', 16);

            // money — see ADR-0006
            $table->bigInteger('amount_minor');           // UZS × 100
            $table->char('currency', 3)->default('UZS');

            // optional original-currency snapshot
            $table->bigInteger('original_amount_minor')->nullable();
            $table->char('original_currency', 3)->nullable();
            $table->decimal('fx_rate', 18, 6)->nullable();

            $table->date('occurred_on');
            $table->text('note')->nullable();

            // provenance
            $table->string('source', 16)->default('dashboard');   // 'bot' | 'dashboard' | 'import'
            $table->jsonb('source_meta')->nullable();             // raw bot message id, etc.

            $table->timestamps();
            $table->softDeletes();

            // indexes for common queries
            $table->index(['company_id', 'occurred_on']);
            $table->index(['company_id', 'type', 'occurred_on']);
            $table->index(['company_id', 'category_id', 'occurred_on']);
        });

        // CHECK constraints (PostgreSQL)
        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_type_check CHECK (type IN ('income', 'expense'))");
        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_source_check CHECK (source IN ('bot', 'dashboard', 'import'))");
        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_amount_positive CHECK (amount_minor > 0)");
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
```

## Template — alter table

For altering, **never** drop and recreate. Use `Schema::table()`:

```php
public function up(): void
{
    Schema::table('transactions', function (Blueprint $table): void {
        $table->string('counterparty', 120)->nullable()->after('note');
        $table->index(['company_id', 'counterparty']);
    });
}

public function down(): void
{
    Schema::table('transactions', function (Blueprint $table): void {
        $table->dropIndex(['company_id', 'counterparty']);
        $table->dropColumn('counterparty');
    });
}
```

## PostgreSQL-specific niceties

- Use `jsonb` not `json` — `jsonb` is indexable and faster.
- For partial indexes (e.g. only soft-not-deleted rows): drop into `DB::statement("CREATE INDEX ... WHERE deleted_at IS NULL")`.
- For case-insensitive uniqueness: store `lower(email)` in a separate computed column or use `citext` extension (declare in `docker/postgres/init.sql`).

## Quality gate

After writing:

```bash
make migrate            # apply
make shell
php artisan migrate:rollback --step=1   # confirm down() works
php artisan migrate                      # re-apply
make stan                                # types still happy?
```

Then update `docs/DB_SCHEMA.md` — the schema doc must always match reality. If you forget this, future Claude sessions will trust the doc and produce wrong code.

## Don't do this

- ❌ `$table->decimal('amount', 15, 2)` — violates ADR-0006
- ❌ `$table->enum('type', ['income', 'expense'])` — PostgreSQL ENUMs are immutable; use string + CHECK
- ❌ `$table->dropColumn('foo')` without first dropping any indexes that reference it
- ❌ `Schema::drop('table')` in `down()` for an alter migration — only the create migration drops the table
- ❌ Editing an already-shipped migration. Create a new one. ALWAYS.
- ❌ `php artisan migrate:fresh` in production — destructive. The Makefile only exposes `fresh` for dev.
