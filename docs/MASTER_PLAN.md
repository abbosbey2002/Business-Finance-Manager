# Master Plan — Business Finance Manager

Date: 2026-04-27
Owner: Senior Architect (Claude)
Spec: `claude.MD` (root)
Related: `AUDIT.md`, `DECISIONS.md`, `QUESTIONS.md`

---

## Executive Summary

We are building a two-surface product for small and medium businesses in Uzbekistan: a **Telegram bot** that captures income and expenses through voice or text, and a **web dashboard** where the owner and finance team see and manage that data. The bot does the input work — the dashboard does the thinking work. Both share the same database, the same categories, and the same business logic, talking to each other through queued events.

The technical stack is deliberately conservative — Laravel 12, PostgreSQL, Redis, Docker — because the spec rewards a polished, trustworthy product, not a stack flex. Where we'll spend our effort is on the AI pipeline (Whisper + tool-calling GPT for safe Q&A), the UX of empty states and onboarding, and the **bonus feature**: a cash-flow forecast with burn-rate alerts that no Uzbek SMB tool currently offers in Telegram.

The repository starts empty. The plan below takes us from nothing to a deployable product in seven phases. After each phase we hit hard quality gates (tests pass, PHPStan level 8 clean, Docker stack boots) before moving on.

---

## Module Breakdown

Each module is a `nwidart/laravel-modules` package under `Modules/`.

| # | Module | Responsibility | Depends on |
|---|--------|----------------|------------|
| 1 | **Auth** | User accounts, login/register, Telegram-link tokens, password reset | — |
| 2 | **Company** | Company entity, members, roles (owner/accountant/staff), invitations | Auth |
| 3 | **Category** | Income & expense categories (system defaults + custom per company) | Company |
| 4 | **Transaction** | The core ledger: amounts, type, category, date, note, attachments, edit history | Company, Category |
| 5 | **Bot** | Telegram webhook, message handling, voice download, reply sender | Transaction, Ai |
| 6 | **Ai** | OpenAI client wrapper, Whisper transcription, intent classifier, Q&A tools | Transaction |
| 7 | **Analytics** | Aggregations, period comparisons, breakdowns — the engine behind dashboard charts and bot Q&A | Transaction |
| 8 | **Forecast** *(bonus)* | Cash-flow projection, burn-rate detection, alert thresholds | Transaction, Analytics |
| 9 | **Dashboard** | Web UI: Overview, Transactions, Analytics, Categories, Settings, Onboarding | All above |
| 10 | **Notification** | Telegram alerts + in-app notifications routing | Bot |

Cross-module rules:
- A module **never imports** another module's Eloquent model directly. It calls a Service contract or listens for an Event.
- Each module owns its migrations and seeders.
- Public surface of a module is defined in `Modules/{X}/Services/Contracts/*.php`.

---

## Phase Roadmap

### Phase 0 — Discovery & Planning *(this phase, in progress)*

- [x] Read `claude.MD`
- [x] Audit current repo (`docs/AUDIT.md`)
- [x] Open questions (`docs/QUESTIONS.md`)
- [x] Initial ADRs (`docs/DECISIONS.md`)
- [x] Master Plan (this file)
- [ ] **User approves plan** ← we are here

---

### Phase 1 — Foundation & Docker *(complete 2026-04-27)*

- [x] Move `claude.MD` → `docs/SPEC.md`; create new authoritative `CLAUDE.md` at root
- [x] Initialize git repo, `.gitignore`, `.gitattributes`
- [x] Laravel 12 fresh install in `app/` working tree (kept at project root, standard Laravel layout)
- [x] Add `nwidart/laravel-modules`, Pest 3, Larastan 3, Pint, Telescope (dev), Telegram Bot SDK, OpenAI PHP client (no Reverb — ADR-0010)
- [x] Wire TailAdmin: copied `style.css` and `index.js` (+ `components/`) into Laravel `resources/{css,js}`; Vite + Tailwind 4 + `@tailwindcss/forms`
- [x] Multi-stage `Dockerfile` (composer → node → php-fpm:8.4-alpine, non-root `app` user)
- [x] `docker-compose.yml`: app, nginx, postgres, redis, queue, scheduler, node, mailpit, adminer
- [x] `docker-compose.prod.yml` override
- [x] `docker/nginx/default.conf`, `docker/php/{php.ini, www.conf}`, `docker/postgres/init.sql`
- [x] `Makefile` with all convenience targets
- [x] `.env.example` — every variable documented (app, db, redis, OpenAI, Telegram, FX, Forecast)
- [x] **Quality gate:** `make up` → all 8 services healthy; `GET /` and `GET /up` return 200

### Phase 2 — `.claude/` Configuration

- [ ] `.claude/settings.json` — permissions, env defaults
- [ ] `.claude/commands/` — review, test, migrate, module-new, audit-security, api-doc
- [ ] `.claude/agents/` — db-architect, api-builder, test-writer, security-auditor, refactorer
- [ ] `.claude/skills/` — laravel-module, api-endpoint, migration-safe, telegram-bot-flow
- [ ] `.claude/hooks/` — pre-commit (Pint + PHPStan), post-edit (auto-format)
- [ ] Updated root `CLAUDE.md` — single source of truth for future sessions

### Phase 3 — Database & Models

- [ ] `docs/DB_SCHEMA.md` — every table, column, index, FK, sample row, Mermaid ER diagram
- [ ] Migrations:
  - users (Laravel default + telegram_id, language, timezone)
  - companies, company_members
  - categories (system + per-company), category_translations
  - transactions, transaction_edits (audit log), transaction_attachments
  - telegram_messages (raw inbound log), telegram_jobs (processing state)
  - forecast_alerts, forecast_thresholds
  - personal_access_tokens (Sanctum)
  - jobs, failed_jobs (queue tables)
- [ ] Eloquent models with relationships + factories
- [ ] Seeders: default categories (Uzbek), demo company, demo transactions
- [ ] **Quality gate:** `php artisan migrate:fresh --seed` succeeds; PHPStan clean

### Phase 4 — Core Domain (Modules 1-4)

- [ ] **Auth Module** — registration, login, password reset, email verification, Telegram link tokens (`/start <token>`)
- [ ] **Company Module** — CRUD, member invitation, role guard policies
- [ ] **Category Module** — CRUD, system-default seeding, color/icon per category
- [ ] **Transaction Module** — CRUD service, edit-history audit, validation, money-cast
- [ ] Pest feature tests for each happy path + failure path
- [ ] **Quality gate:** all tests green, PHPStan level 8

### Phase 5 — Telegram Bot & AI Pipeline (Modules 5-7)

- [ ] **Ai Module**
  - `OpenAi\WhisperClient` (audio → text)
  - `OpenAi\IntentClassifier` (text → {intent, slots})
  - `OpenAi\AnswerGenerator` (Q&A with tool-calling against `Analytics`)
  - `Tools\GetTotalTool`, `Tools\ListTransactionsTool`, `Tools\BreakdownTool`, `Tools\ComparePeriodsTool`
- [ ] **Bot Module**
  - Webhook controller (auth → store raw → dispatch job)
  - `ProcessTelegramMessage` job
  - State machine: awaiting amount / awaiting category / confirmed / cancelled
  - Inline keyboard helpers (✅ Confirm, ✏️ Edit, 🗑 Delete, "Choose category")
  - Reply formatter (locale-aware: Uzbek-Latin / Russian / English)
- [ ] **Analytics Module**
  - `TotalsService::forPeriod(company, type, range)`
  - `BreakdownService::byCategory(company, range)`
  - `CompareService::periodOverPeriod(company, range)`
  - These are the *only* methods the AI tools call — single source of truth
- [ ] Pest tests with mocked OpenAI; happy paths + ambiguous-input paths
- [ ] **Quality gate:** end-to-end bot test (text → transaction in DB) green

### Phase 6 — Web Dashboard (Module 9)

- [ ] Layout: sidebar nav, top bar, command-palette (⌘K) for power users
- [ ] **Onboarding flow** for new users — link Telegram, choose default categories, set company info
- [ ] **Empty states** — every page has a designed empty state, not blank
- [ ] **Overview page** — KPI cards (income, expense, net, vs last period), recent activity list, mini-chart, **quick-add modal**
- [ ] **Transactions page** — table, filters (date, type, category, search), inline edit, inline delete, bulk actions
- [ ] **Analytics page** — line chart (cash flow over time), donut (expense breakdown), top counterparties (if note-mining), heatmap (busy days)
- [ ] **Categories page** — list, create, rename, recolor, archive
- [ ] **Settings** — company, members, integrations (Telegram link, OpenAI key per workspace if BYOK)
- [ ] (Real-time wiring removed — ADR-0010. Dashboard refreshes on page load only.)
- [ ] Polish pass — typography scale, spacing rhythm, motion (subtle), dark mode optional
- [ ] **Quality gate:** UX checklist (see end of doc) signed off

### Phase 7 — Bonus Feature: Cash-flow Forecast (Module 8)

- [ ] Detect recurring transactions (rent monthly, salaries, regular suppliers) via simple frequency analysis
- [ ] Project 30/60/90-day cash position
- [ ] User sets a "minimum balance" threshold per company
- [ ] Background job runs daily; if projection crosses threshold within horizon → push alert via Telegram + dashboard
- [ ] Forecast widget on Overview page (line chart with shaded confidence band)
- [ ] **Quality gate:** seeded fixture demo where alert fires correctly

### Phase 8 — Hardening, Docs, Deploy

- [ ] API docs generated (Scribe)
- [ ] `docs/DEPLOYMENT.md` — VPS guide (Hetzner / DO), Caddy + Let's Encrypt, GitHub Actions CI
- [ ] `docs/CONTRIBUTING.md`
- [ ] Per-module docs in `docs/modules/`
- [ ] Security pass: rate limit webhook, secret hygiene, SQLi/XSS audit, CSRF, signed Telegram updates if available
- [ ] Performance pass: Telescope / Debugbar review, eager loading, indexes, query log
- [ ] Final README

---

## Risk Register

(Carried forward from `AUDIT.md` and expanded.)

| # | Risk | Likelihood | Impact | Mitigation |
|---|------|-----------|--------|------------|
| R1 | OpenAI cost spikes from long voice notes | High | Medium | Cap audio at 60s, queue, daily per-company budget guard |
| R2 | Wrong transaction saved silently | High | High | Confidence threshold; ask follow-up; full audit log |
| R3 | LLM hallucinated numbers in Q&A | Medium | High | Tool-calling only; never let LLM produce numerics |
| R4 | Telegram webhook downtime → lost messages | Medium | High | Webhook persists raw payload first; jobs retry from raw |
| R5 | Dashboard feels "static" without auto-refresh | Low | Low | Owner explicitly opted out (ADR-0010). If raised, add HTMX 30s polling on Overview KPIs |
| R6 | Large UZS numbers display awkwardly | Medium | Low | Format with non-breaking thin space thousand separators |
| R7 | First-time empty dashboard feels barren | Medium | High | Designed empty state with sample-data toggle ("Show me what this looks like full") |
| R8 | Reviewer judges UI as "generic template" | Medium | Critical | Custom design tokens, opinionated typography, deliberate color palette, no Bootstrap-y vibes |
| R9 | Multi-tenant data leak via N+1 or missing scope | Low | Critical | Global `CompanyScope`, Pest test for tenant isolation, code review checklist |
| R10 | Time-zone bugs in "this week / this month" | Medium | Medium | Store all timestamps UTC; render in `Asia/Tashkent`; test boundary days |

---

## Success Criteria

The project is complete when **all** are true:

1. `make up` brings the entire stack to a healthy state on a clean machine.
2. `make migrate` then `make seed` populates a working demo company.
3. `make test` runs ≥ 60 Pest tests, all green, covering every module.
4. PHPStan level 8 reports zero errors. Pint reports zero formatting issues.
5. A new user can: register on the dashboard → link their Telegram → send a voice message in Uzbek → reload the Overview page → see the transaction reflected within seconds (real-time push deferred per ADR-0010).
6. A user can ask the bot "Bu oy nima sotib oldik?" / "How much did we spend this month?" and receive a numerically correct answer with the underlying transactions referenced.
7. The bonus Cash-flow Forecast widget renders on the Overview, and the seeded demo includes a triggered alert.
8. All documents in the `docs/` checklist exist and are non-empty.
9. The UX Review Checklist (below) is signed off.

---

## UX Review Checklist (gate for Phase 6)

- [ ] Typography uses a deliberate scale (one font, three sizes max per page).
- [ ] Color palette is intentional — not generic Tailwind blue/gray.
- [ ] Empty states have an illustration or icon, a clear sentence, and a primary CTA.
- [ ] Numbers use thousand separators and a consistent currency format.
- [ ] Hover, focus, and active states are visible on every interactive element.
- [ ] Loading states exist for any async action — never a frozen screen.
- [ ] Error states are human ("Bu kategoriya allaqachon mavjud", not "422 Unprocessable Entity").
- [ ] Mobile breakpoint tested (the bot is mobile, but owners check the dashboard from phones).
- [ ] Onboarding flow takes ≤ 60 seconds for a brand-new user.
- [ ] Quick-add transaction takes ≤ 3 keystrokes for the common case (number + Enter).
