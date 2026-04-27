# Open Questions for the Product Owner

Status: **Awaiting answers before Phase 1 implementation**.
Default assumptions are listed for each question — if you don't answer, we proceed with the default and note it in `DECISIONS.md`.

## Q1. Bot response language

**Question:** What language should the bot respond in by default?

**Options:**
- (a) Uzbek (Latin) — e.g. "Yozib oldim: 50 000 so'm — Logistika"
- (b) Uzbek (Cyrillic)
- (c) Russian
- (d) Auto-detect per user (from Telegram `language_code`, fallback Uzbek-Latin)

**Default if no answer:** **(d) Auto-detect**, fallback to Uzbek (Latin). Bot remembers each user's chosen language after the first message.

---

## Q2. Currency

**Question:** UZS only, or multi-currency?

**Options:**
- (a) UZS only — simplest, matches typical Uzbek SMB
- (b) UZS + USD with manual FX rate per transaction
- (c) UZS + USD + RUB with daily auto-refreshed CBU rates

**Default if no answer:** **(b)**. Native UZS, optional USD per transaction, FX stored on the row so historical reports stay correct.

---

## Q3. Multi-tenancy model

**Question:** How is data scoped?

**Options:**
- (a) One company per Telegram chat (simplest)
- (b) Telegram users belong to a Company; multiple users (owner, accountant, manager) share the same company books
- (c) Each user has personal books

**Default:** **(b)**. The spec says "the team can query" — strongly implies shared company books with role-based access.

---

## Q4. Default categories for Uzbek SMBs

**Question:** Confirm the proposed seed list.

**Proposed expense categories:**
Logistika, Ish haqi, Ijara, Kommunal, Marketing, Soliq, Mahsulot xaridi, Texnika, Bank komissiyasi, Mehmondo'stlik, Boshqa.

**Proposed income categories:**
Sotuvlar, Xizmatlar, Investitsiya, Qarz qaytishi, Boshqa daromad.

**Default if no answer:** Use the list above. Users can add/rename/delete.

---

## Q5. Bonus feature — pick one (or propose your own)

The spec rewards "one feature you think this business genuinely needs." Three proposals, ranked by my conviction:

### 🥇 Option A — **Cash-flow Forecast & Burn-rate Alerts** *(my recommendation)*
- Projects 30/60/90-day cash position from recurring patterns.
- Telegram alert when projected balance falls below a user-set floor.
- Why: every Uzbek SMB owner I'd build for asks "kelasi oy maoshga yetadimi?" — this answers that automatically.

### 🥈 Option B — **Receipt / Invoice OCR**
- User photographs a receipt → vision model extracts amount + vendor + date → one-tap confirm.
- Why: complements voice; covers cases where voice is socially awkward.

### 🥉 Option C — **Counterparty Ledger ("kim qancha qarz")**
- Track receivables and payables per supplier/customer.
- Telegram reminders for overdue balances.
- Why: informal credit ("nasiya") is huge in Uzbek commerce.

**Default if no answer:** **Option A — Cash-flow Forecast.**

---

## Q6. OpenAI API key & fallback

**Question:** Will you provide an OpenAI API key, or should we add a fallback (e.g. self-hosted faster-whisper)?

**Default:** Build for OpenAI Whisper + GPT primarily. Add a clean provider interface so a local Whisper container can be swapped in without code change.

---

## Q7. Hosting target

**Question:** Where will this run in production?

**Options:** Self-managed VPS (DigitalOcean / Hetzner) | Railway / Render | Other.

**Default:** Write `DEPLOYMENT.md` for a generic VPS with the same Docker Compose stack + Caddy/Nginx + Let's Encrypt.

---

## Q8. Frontend approach ✅ RESOLVED

**Owner decision (2026-04-27):** Server-rendered **Blade + HTML template + Tailwind**. No Livewire.

**Template chosen and installed:** [TailAdmin Free Tailwind Dashboard](https://github.com/TailAdmin/tailadmin-free-tailwind-dashboard-template) v2.0.1 — MIT licensed, Tailwind 4, Alpine.js, ApexCharts + Chart.js + FullCalendar bundled. Vendored at `resources/dashboard-template/tailadmin/`.

**Stack:**
- Blade templates extending a single `layouts/app.blade.php` lifted from TailAdmin's sidebar+topbar.
- Tailwind CSS 4 (TailAdmin's `style.css` is the seed).
- Alpine.js for dropdowns, modals, tabs (already used by TailAdmin).
- ApexCharts / Chart.js for analytics charts.
- Vite for the asset pipeline.

The earlier Livewire choice (ADR-0004) is **superseded by ADR-0009**.

---

## Q9. Real-time updates in the dashboard ✅ RESOLVED

**Owner decision (2026-04-27):** **No real-time updates needed.** Dashboard refreshes on page load / user-triggered refresh. Reverb / Laravel Echo / WebSockets dropped from scope.

**Consequences:**
- No `reverb` service in Docker Compose.
- Dashboard pages simply re-query on full reload.
- Bot still emits domain events (for forecast jobs, audit log) but they are not broadcast to a browser.
- If we ever want "live feel" later, the simplest path is HTMX polling (`hx-trigger="every 30s"`) on KPI cards — easy to add post-MVP.

The ADR-0009 real-time section is **withdrawn**; ADR-0010 records this scope reduction.

---

## Q10. Telegram bot username & creation

**Question:** Have you already created the bot via @BotFather and have a token? If yes, please paste the token into `.env` after Phase 1. If no, we'll document the BotFather setup in `README.md`.
