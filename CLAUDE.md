# Business Finance Manager — Project Memory

> Source of truth for Claude sessions. Read this before doing anything.
> Spec: [`docs/SPEC.md`](docs/SPEC.md). Do not edit the spec — it is the immutable brief.

## What this is

A two-surface finance app for small and medium businesses in Uzbekistan:

1. **Telegram bot** — accepts voice + text from owners and staff, captures income/expense transactions, answers natural-language questions about company finances.
2. **Web dashboard** — multi-page app where the owner / finance team review, filter, edit, and analyze the data the bot has collected. Includes a Cash-flow Forecast bonus feature.

Built as a hard-difficulty technical assessment. Polish, trustworthy UX, and one self-chosen bonus feature are weighted heavily in evaluation.

## Tech stack (locked in `docs/DECISIONS.md`)

| Layer | Choice | ADR |
|---|---|---|
| Framework | Laravel 12.x | ADR-0001 |
| Language | PHP 8.3+ | ADR-0001 |
| Database | PostgreSQL 16 | — |
| Queue / cache | Redis 7 | — |
| Modules | `nwidart/laravel-modules` | ADR-0003 |
| Frontend | **Blade + TailAdmin (Tailwind 4) + Alpine.js**, vendored at `resources/dashboard-template/tailadmin/` | ADR-0009 |
| Charts | ApexCharts + Chart.js (ship with TailAdmin) | ADR-0009 |
| Real-time | **None.** Page reload only. | ADR-0010 |
| Bot | `irazasyed/telegram-bot-sdk` | — |
| AI | OpenAI Whisper + GPT (tool-calling) | ADR-0008 |
| Tests | Pest 3 | — |
| Static analysis | PHPStan level 8 + Larastan | — |
| Style | Laravel Pint | — |
| Containers | Docker + Docker Compose; **Makefile is the user-facing entrypoint** | ADR-0002 |

The host machine has only Docker installed — no host PHP/Composer/Node/Postgres. **Never suggest "install PHP locally" steps.** Every dev command runs through containers via `make ...`.

## Modules

Each module is independent; cross-module communication via Events or explicit Service contracts only — never direct model imports.

| Module | Responsibility |
|---|---|
| Auth | User accounts, login/register, Telegram-link tokens |
| Company | Company entity, members, roles (owner / accountant / staff) |
| Category | Income & expense categories (system defaults + custom) |
| Transaction | The core ledger: amounts, type, category, date, note, attachments, edit history |
| Bot | Telegram webhook, message handling, voice download, reply sender |
| Ai | OpenAI client, Whisper transcription, intent classifier, Q&A tools |
| Analytics | Aggregations, period comparisons, breakdowns |
| Forecast | Cash-flow projection + burn-rate alerts (bonus feature) |
| Dashboard | Web UI: Overview, Transactions, Analytics, Categories, Settings, Onboarding |
| Notification | Telegram alerts + in-app notifications routing |

Full breakdown in [`docs/MASTER_PLAN.md`](docs/MASTER_PLAN.md).

## Coding conventions (non-negotiable)

- **Pattern:** Controller → Service → Model. Business logic in Services, never in Controllers. Validation in Form Requests. API responses through Resource classes.
- **Modules:** Eloquent models live in `Modules/{Name}/Entities/`, NOT `app/Models/`.
- **Cross-module:** Type-hint the Service contract from `Modules/{Name}/Services/Contracts/`. Never `use Modules\Foo\Entities\...` from outside `Foo`.
- **Money:** Stored as `BIGINT amount_minor` (UZS × 100 = tiyin). Wrap in a `Money` value object. Never `decimal`, never `float`. ADR-0006.
- **Currency:** Default UZS. Optional original-currency snapshot (`original_currency`, `original_amount_minor`, `fx_rate`) for USD/RUB transactions. ADR-0005.
- **Bot:** Webhook is queue-only. Never call OpenAI or Telegram synchronously from a controller. ADR-0007.
- **AI Q&A:** LLM answers numeric questions only by calling structured tools that hit deterministic SQL. LLM never produces numbers from its own reasoning. ADR-0008.
- **Multi-tenancy:** Every query is scoped by Company via global scope + service contracts. Tenancy isolation has dedicated tests for every multi-tenant query.
- **Migrations:** One concern per migration. Working `down()`. Indexes on every FK and every WHERE/ORDER BY column. PostgreSQL CHECK constraints, not ENUMs. See `.claude/skills/migration-safe/SKILL.md`.
- **`$fillable` not `$guarded`** on every model.
- **Localization:** Three locales in every module — `uz`, `ru`, `en`. Empty-state and error copy is product copy, not "No data found".

## Database conventions

| Rule | Detail |
|---|---|
| Primary key | `$table->id()` (bigint unsigned). UUIDs only when the column is publicly exposed (e.g. share-tokens). |
| Timestamps | `$table->timestamps()` everywhere; `$table->softDeletes()` where deletes should be reversible. |
| Money | `BIGINT amount_minor` + `char(3) currency default 'UZS'`. |
| Status | `string` + raw SQL `CHECK` constraint. Never `$table->enum()`. |
| Phone | `varchar(20)`, stored international format `+998XXXXXXXXX` (no spaces in storage). |
| JSON | `jsonb`, never `json`. |
| FK | `foreignId('x_id')->constrained('xs')->...OnDelete()->...OnUpdate()`. Always explicit. |

Schema reference: [`docs/DB_SCHEMA.md`](docs/DB_SCHEMA.md) (built in Phase 3).

## Testing

- Pest 3 under `Modules/{X}/Tests/{Feature,Unit}/`. Cross-module integration in root `tests/`.
- `OpenAI::fake()`, `Telegram::fake()`, `Http::preventStrayRequests()` are global in `Pest.php` — tests never hit real external services.
- Critical paths target ≥ 90% coverage: `Modules/Bot/Handlers/`, `Modules/Ai/Tools/`, `Modules/Transaction/Services/`. Other code ≥ 70%.
- Tenancy test for every Service method that takes a `Company`. Asserts data does not leak.
- Money assertions on `amount_minor` (integer), never on formatted strings.
- See `.claude/skills/pest-test/SKILL.md`.

## Git workflow

- Small commits, conventional format: `feat(module): …`, `fix(module): …`, `refactor(module): …`, `docs: …`, `chore(deps): …`.
- Every commit must pass `make pint`, `make stan`, `make test`. Pre-commit hook enforces this.
- Branch names: `feat/{module}-{short-desc}`, `fix/{module}-{ticket}`. Master always green.
- Never `--no-verify`. If a hook fails, fix the underlying issue.

## Common commands (via Makefile)

```
make up              # docker compose up -d
make down            # stop everything
make build           # rebuild images
make logs            # tail logs
make shell           # bash inside the app container
make migrate         # run pending migrations
make fresh           # migrate:fresh --seed (DEV only)
make test            # full Pest suite
make pint            # auto-format
make stan            # PHPStan level 8
make api-doc         # regenerate Scribe API docs
```

## Communication preference

- **Conversation with the user:** Uzbek (Latin script). Plans, questions, status updates → Uzbek.
- **Code, comments, commit messages, ADRs, doc files:** English.
- When presenting a plan or asking questions, switch to Uzbek even if mid-task.

## Memory

A persistent memory system lives at `/Users/macbook/.claude/projects/-Users-macbook-Desktop-tz-data365/memory/`. Always read `MEMORY.md` and the indexed files before making assumptions about prior decisions, the user's role, or the project state.

## Skills (project-local at `.claude/skills/`)

Use these for repeated workflows:

- **module-new** — scaffold a new module
- **migration-safe** — write a migration following project conventions
- **bot-handler** — add a Telegram intent / command handler
- **ai-tool** — add a new LLM-callable Q&A tool
- **dashboard-page** — port a TailAdmin page into Blade
- **pest-test** — write tests with the right mocks and patterns
- **quality-gate** — final checks before declaring a phase or PR complete

## Decisions still owed

A few open questions remain in [`docs/QUESTIONS.md`](docs/QUESTIONS.md). Default answers documented; the owner has approved proceeding with defaults.

## Phase status

Tracked at the top of [`docs/MASTER_PLAN.md`](docs/MASTER_PLAN.md). Currently: **Phases 1, 3, 4, 6** complete (2026-04-27) — Docker stack, DB schema, core domain (Auth/Company/Category/Transaction/Analytics), dashboard UI (Overview/Transactions/Analytics/Categories/Settings) wired with auth. Next up: **Phase 5 — Telegram Bot + AI**, then **Phase 7 — Forecast (bonus)**, then **Phase 8 — Hardening**.
