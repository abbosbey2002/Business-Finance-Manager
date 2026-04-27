# Architecture Decision Records

Each ADR is a short note: **Context → Decision → Consequences**. Append-only. Never edit a past ADR — supersede it with a new one.

---

## ADR-0001 — Use Laravel 12, not Laravel 11

**Date:** 2026-04-27
**Status:** Accepted

**Context.** The user-prompt boilerplate template suggests "Laravel 11.x", but the actual product specification (`claude.MD`) explicitly mandates "Laravel 12". The boilerplate is generic; the spec is authoritative.

**Decision.** Target **Laravel 12.x** with **PHP 8.3+**. Pest 3, PHPStan + Larastan latest, Pint latest.

**Consequences.**
- Use `laravel/framework: ^12.0` in `composer.json`.
- All third-party packages must support Laravel 12 (verify before adding).
- `nwidart/laravel-modules` v12 line.

---

## ADR-0002 — Dockerized development from day one

**Date:** 2026-04-27
**Status:** Accepted

**Context.** The host machine has only Docker installed — no PHP, Composer, Node, or PostgreSQL. The team is heterogeneous (Mac/Linux). Reproducible environment matters.

**Decision.** Every command runs through Docker Compose. The `Makefile` is the user-facing entrypoint (`make up`, `make migrate`, `make test`). No "install PHP locally" step in the README.

**Consequences.**
- Slower first-time `make build` (~5 min).
- Faster onboarding afterwards (one command).
- CI uses the same images.

---

## ADR-0003 — Modular monolith via `nwidart/laravel-modules`

**Date:** 2026-04-27
**Status:** Accepted

**Context.** The product has clear bounded contexts: Auth, Companies, Categories, Transactions, Telegram bot, Analytics, Reports, Forecast (bonus). Putting all of this in `app/` will quickly become unmaintainable. Going to microservices is overkill for an MVP.

**Decision.** Use `nwidart/laravel-modules`. Each bounded context lives in `Modules/{Name}/` with its own routes, controllers, services, models, migrations, and tests. Cross-module communication happens **only** via Events or explicit Service contracts.

**Consequences.**
- Higher discoverability — a new dev finds Telegram code in `Modules/Bot/`, not scattered.
- A small overhead per module (`module.json`, ServiceProvider).
- The Modules list and dependency graph are documented in `MASTER_PLAN.md`.

---

## ADR-0004 — Livewire 3 over SPA for the dashboard

**Date:** 2026-04-27
**Status:** Superseded by ADR-0009 (2026-04-27)

**Context.** The dashboard is internal, data-heavy, and benefits from being fast to build and easy to maintain. The mobile surface is already covered by the Telegram bot — there is no real need for a full SPA.

**Decision.** Server-side render with Blade + Livewire 3 + Alpine + Tailwind. Use Volt single-file components for compactness. Use Reverb (Laravel WebSockets) to push real-time updates from the bot into open dashboard pages.

**Consequences.**
- Single language (PHP) for the whole app — easier reasoning.
- No webpack/Vite SPA build complexity beyond Tailwind compilation.
- Live-updating widgets without writing a JS framework.

---

## ADR-0009 — Use Blade + TailAdmin (HTML/Tailwind) instead of Livewire

**Date:** 2026-04-27
**Status:** Accepted (supersedes ADR-0004)
**Decided by:** Product owner explicitly requested HTML template + Tailwind, no Livewire.

**Context.** Owner prefers a static HTML template foundation with server-rendered Blade — no Livewire component framework. Constraints from owner:
- Frontend must use plain HTML + Tailwind, not Livewire.
- A free, well-known dashboard template is preferred so we don't reinvent layout primitives.

**Decision.** Adopt **TailAdmin Free Tailwind Dashboard Template** (v2.0.1, MIT, [GitHub](https://github.com/TailAdmin/tailadmin-free-tailwind-dashboard-template)) as the visual foundation. Vendor the upstream into `resources/dashboard-template/tailadmin/` and port pages into Blade templates under `Modules/Dashboard/Resources/views/`.

Stack for the dashboard:
- **Blade** for templating (extends a single `layouts/app.blade.php` lifted from TailAdmin's sidebar+topbar).
- **Tailwind CSS 4** as the styling layer (TailAdmin's `style.css` is the seed).
- **Alpine.js** for client-side interactivity (dropdowns, modals, tabs) — already used by TailAdmin.
- **ApexCharts + Chart.js** for charts (both ship with TailAdmin).
- **HTMX** *(optional, evaluated per-page)* for partial updates without writing AJAX glue. Only adopted if needed; not the default.
- **Vite** for asset compilation (the standard Laravel pipeline).

**Real-time updates.** Originally planned via Reverb + Echo. **Withdrawn — see ADR-0010** (owner explicitly opted out of real-time).

**Consequences.**
- A complete, polished design system out of the box — significantly reduces "looks generic" risk.
- More handwritten markup vs. Livewire components — slightly more code per page, but more transparent.
- TailAdmin must be re-themed (colors, logo, copy) so it does not look like a TailAdmin demo.
- The `livewire-page` skill is replaced by the `dashboard-page` skill (Blade + TailAdmin port).

---

## ADR-0010 — No real-time dashboard updates (drop Reverb)

**Date:** 2026-04-27
**Status:** Accepted
**Decided by:** Product owner (Q9 in `QUESTIONS.md`).

**Context.** ADR-0004 and the original ADR-0009 draft included Reverb / Laravel Echo so the dashboard would auto-refresh when a bot transaction landed. The owner has decided real-time is not needed for MVP.

**Decision.** Drop Reverb / Echo / WebSockets from scope. Dashboard pages render fresh data on each request; users refresh manually (or click a list filter, which re-queries).

**Consequences.**
- Remove `reverb` service from `docker-compose.yml`.
- Remove `pusher/pusher-php-server` and `laravel/reverb` from `composer.json` plan.
- Remove `laravel-echo` and `pusher-js` from the frontend stack.
- The Bot module still fires domain events (`TransactionRecorded`, `TransactionDeleted`) — they remain useful for the Forecast job, the audit log, and any future feature. They simply do not implement `ShouldBroadcast`.
- Dashboard tests no longer assert on broadcast events — only on rendered HTML.
- If real-time is ever re-introduced (post-MVP), the cheapest path is HTMX polling (`hx-trigger="every 30s"`) — no infrastructure required.

---

## ADR-0005 — UZS as base currency, optional USD per transaction

**Date:** 2026-04-27
**Status:** Proposed (Q2)

**Context.** Uzbek SMBs operate primarily in UZS but settle some payments in USD (rent, imports). Multi-currency complicates reporting; single-currency loses fidelity.

**Decision.** Store every transaction with `amount_minor` in `UZS` (bigint, in tiyin = 1/100 so'm) plus optional `original_currency` ('USD'/'RUB') and `original_amount_minor` + `fx_rate` snapshot at time of entry. Reports always render in UZS. Original values are shown for traceability.

**Consequences.**
- One denominator for charts and totals — no FX surprises in historical reports.
- Slight schema overhead (3 extra columns on `transactions`).
- Need a daily CBU rate fetcher (cron job) for auto-suggested FX.

---

## ADR-0006 — Money stored as integer minor units (bigint), not decimal

**Date:** 2026-04-27
**Status:** Accepted

**Context.** UZS amounts are large (e.g. 50 000 000 so'm = $4 000). Decimal columns are fine but Eloquent + JS arithmetic on decimals invites floating-point drift. Tiyin (1/100 so'm) is rarely used in practice but the integer-minor-unit pattern is industry standard.

**Decision.** Store money in `BIGINT` minor units (`amount_minor`) — value × 100. Wrap in a `Money` value object cast on the model. Format on output only.

**Consequences.**
- All arithmetic is integer — exact.
- Need a small helper / cast class.
- The boilerplate's "decimal(15,2)" rule from the prompt is overridden — documented here.

---

## ADR-0007 — All bot interactions are queued, never synchronous

**Date:** 2026-04-27
**Status:** Accepted

**Context.** Voice messages need download → Whisper → LLM intent → DB write. Synchronously this can take 5-15s — Telegram will retry the webhook. Synchronous OpenAI calls also fail loudly when the upstream is slow.

**Decision.** The Telegram webhook controller does **only** authentication + message persistence + dispatching a job. All AI processing happens in queued jobs (Redis-backed). Replies to the user are sent via the Bot API from inside the job.

**Consequences.**
- Webhook responds in <100 ms — no Telegram retry storms.
- Need a `queue` and `scheduler` container in Docker Compose.
- Need a "typing..." indicator from the bot to set user expectations.

---

## ADR-0008 — LLM Q&A is tool-calling only — no free-form numeric answers

**Date:** 2026-04-27
**Status:** Accepted

**Context.** Letting an LLM compute "how much did we spend this month" by reading raw transactions risks hallucination — unacceptable for a finance product.

**Decision.** The LLM is given **structured tools** (`get_total`, `list_transactions`, `breakdown_by_category`, `compare_periods`) backed by deterministic SQL. The LLM only chooses *which* tool to call with *which* parameters. Final numbers always come from the database.

**Consequences.**
- Trustworthy answers.
- Slightly more engineering up-front (tool schemas + handlers).
- The same tool layer powers the dashboard's quick-question widget.
