---
name: quality-gate
description: Run all required quality checks before declaring a phase, feature, or PR complete. Trigger before commits, before claiming a phase done in MASTER_PLAN.md, after large refactors, or whenever the user asks "is this ready?". This is the gate that ships clean code.
---

# Run the quality gate

The `MASTER_PLAN.md` lists hard quality gates between phases. This skill is the runbook — run it sequentially, fix on failure, never bypass.

## The gate (in order — stop on first failure)

### 1. Code style

```bash
make pint
```

Pint applies Laravel's style rules. After running, verify the diff makes sense before staging — Pint occasionally reformats things in surprising ways.

CI runs `pint --test` which only reports drift. Local `make pint` fixes it.

### 2. Static analysis (PHPStan level 8 + Larastan)

```bash
make stan
```

This is the strictest of the gates. Common failures and how to fix them:

- **"Unsafe usage of new static()"** in factories → that's how Laravel factories work; baseline it in `phpstan-baseline.neon` only if it's a framework method, never for our code.
- **"Method has parameter $x with no type specified"** → add the type. No `mixed` cop-outs unless truly necessary.
- **"Cannot access offset 'foo' on mixed"** → cast the array shape or use a DTO.

If a rule is genuinely wrong for our codebase, document the suppression in `docs/DECISIONS.md` and add to `phpstan.neon`'s `ignoreErrors` with a regex tight enough not to mask future drift.

### 3. Migrations clean

```bash
make migrate-fresh-test     # uses TEST database, not dev
```

This proves:
- Every migration's `up()` works on a fresh DB
- Foreign keys are ordered correctly
- Seeders run without errors

Then verify rollback:

```bash
docker compose exec app php artisan migrate:rollback --step=1 --database=pgsql_test
docker compose exec app php artisan migrate --database=pgsql_test
```

If `down()` doesn't work, fix it before continuing. ADR-required.

### 4. Tests

```bash
make test
```

- All Pest tests pass
- No skipped tests without an explanation comment
- No `->only()` left in (this would silently skip the rest of the suite)

Then check coverage on touched files:

```bash
docker compose exec app ./vendor/bin/pest --coverage --min=70
```

For files in `Modules/Bot/Handlers/`, `Modules/Ai/Tools/`, `Modules/Transaction/Services/`, the threshold is **90%**, not 70%. These are critical paths.

### 5. Docker stack health

```bash
make down
make build         # rebuild — catches Dockerfile drift
make up
make logs | head -100
```

Verify:
- `app`, `nginx`, `postgres`, `redis`, `queue`, `scheduler`, `node` all show "healthy" or running
- No restart loops (compare `docker compose ps` over 30s)
- `http://localhost` returns 200
- `http://localhost/up` (Laravel health endpoint) returns 200
- Vite dev server responds at `http://localhost:5173` (assets compile, HMR works)

### 6. Smoke run of critical paths

These are manual but quick. Do them.

- [ ] **Register a new account** on the dashboard → email verification redirect works → login works
- [ ] **Link Telegram** → `/start <token>` from the bot in dev with ngrok → user is linked
- [ ] **Send a voice message** → reload Overview → transaction appears within seconds
- [ ] **Quick-add from Overview** → transaction appears in the list after submit
- [ ] **Edit** a transaction → reflects in Analytics totals after save
- [ ] **Delete** a transaction → reflects in Overview totals after confirm
- [ ] **Filter by date+category** on Transactions page → URL updates → refresh preserves state
- [ ] **Bot Q&A** "Bu oy qancha sarfladik?" → returns a number that matches Overview

If any of these fails, it's a bug — not a "minor issue." Fix before declaring done.

### 7. N+1 / performance check

Open `/admin/telescope` (dev only — disabled in prod), exercise the Overview, Transactions, and Analytics pages, and look at the Queries tab.

Hard limits per page render:
- Overview: ≤ 8 queries
- Transactions (paginated 25): ≤ 6 queries
- Analytics: ≤ 12 queries

Failures usually mean a missing `with(...)` (eager load) or a `whereHas` that should be a join.

### 8. Documentation in sync

The single biggest source of future-Claude wrong code is stale docs. Verify after touching:

| Touched | Update |
|---------|--------|
| Migration | `docs/DB_SCHEMA.md` (table + ER diagram if shape changed) |
| New module | `docs/modules/{Name}.md` + `docs/MASTER_PLAN.md` |
| New ADR-worthy decision | `docs/DECISIONS.md` |
| New API endpoint | `docs/API.md` (regenerate with `make api-doc` if Scribe is set up) |
| New env var | `.env.example` |
| New Makefile target | This skill + README |

### 9. Security pass (lightweight)

```bash
docker compose exec app composer audit
docker compose exec app npm audit --omit=dev
```

Plus a manual sweep for:
- `dd(`, `dump(`, `var_dump(`, `print_r(`, `console.log` left in production paths
- Hard-coded secrets (look for `sk-`, `Bearer `, `xoxb-`, etc.) → `git grep -E '(sk-[a-zA-Z0-9]{20,}|Bearer [A-Za-z0-9]{20,})'`
- `->raw(...)` in Eloquent without parameter binding
- Missing `$this->authorize(...)` on state-mutating controller actions

### 10. Final commit posture

```bash
git status            # nothing untracked that should be committed
git diff --stat       # changes are scoped to the feature
```

Conventional commit message format:

```
feat(bot): add /undo command for last transaction
fix(transaction): handle decimal-comma input on Russian locale
refactor(analytics): extract BreakdownService from controller
docs(adr): record decision to vendor TailAdmin as the dashboard template
```

## When the gate fails

Do not bypass. Each failure mode has a fix:

- **Pint fails** → run `make pint` to auto-fix; commit the formatting
- **PHPStan fails** → fix the type issue; never silence with `// @phpstan-ignore-line` without an ADR note
- **Migration `down()` broken** → fix it; this is non-negotiable
- **Test fails** → fix the code, not the test (unless the test is wrong, which is rare)
- **Docker stack broken** → check `docker compose logs <service>`; common: env var mismatch, port conflict, missing volume
- **Smoke run breaks** → it's a real bug; the gate caught it; thank the gate

## What this gate does NOT cover

These need separate human judgment:

- **UX polish** — use the UX checklist in `MASTER_PLAN.md` Phase 6
- **Copy quality** — empty-state strings, error messages, bot replies (read them out loud)
- **Accessibility** — tab order, focus rings, color contrast (Lighthouse score ≥ 95)
- **Cross-locale layout** — view every page in `uz`, `ru`, `en` — Russian text is 30% longer; if a button breaks layout in `ru`, fix it

## Don't do this

- ❌ `git commit --no-verify` to skip pre-commit hooks. Fix the underlying issue.
- ❌ "PHPStan is being too strict" — it almost always isn't. Read the error twice.
- ❌ Mark a phase complete when smoke run #2 (Telegram link) fails because "ngrok wasn't set up." Set up ngrok and run it.
- ❌ Skip the doc-sync step. Future you (and future Claude) pays the price.
