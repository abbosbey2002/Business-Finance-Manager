# Repository Audit

Date: 2026-04-27
Auditor: Claude (Senior Software Architect role)

## 1. Current State Summary

The repository is **effectively empty**. A single file exists at the project root:

```
/Users/macbook/Desktop/tz/data365/
└── claude.MD          # Technical specification (4.4 KB, uppercase extension)
```

There is **no** Laravel scaffold, **no** `composer.json`, **no** `package.json`, **no** `.env`, **no** `Dockerfile`, **no** `.git` directory, **no** `vendor/`, **no** `node_modules/`. Nothing has been started.

The host machine has Docker (v29.1.3) and Docker Compose (v2.40.3) available. PHP, Composer, Node, and PostgreSQL are **not** installed on the host — therefore all development must happen **inside Docker containers**. This is a constraint we will design around (see DECISIONS.md ADR-0002).

## 2. What Exists and Works

| Item | Status | Notes |
|------|--------|-------|
| `claude.MD` (spec) | ✅ Present | Full technical brief in English with Uzbek tech-stack section |
| Docker Engine | ✅ Available | v29.1.3 |
| Docker Compose | ✅ Available | v2.40.3-desktop |
| PHP / Composer | ❌ Missing on host | Will run inside container |
| Node / NPM | ❌ Missing on host | Will run inside container |
| PostgreSQL client | ❌ Missing on host | Will run inside container |

## 3. What's Missing (per Spec)

Everything. The spec requires us to deliver a full product in two parts:

### Part 1 — Telegram Bot
- Bot accepting **voice + text** messages
- **Whisper** transcription pipeline (OpenAI API)
- LLM-driven intent classification (income / expense / report / question)
- Transaction capture: `amount`, `type`, `category`, `date`, optional `note`
- Natural-language confirmations
- Follow-up clarifying questions when input is ambiguous
- Financial Q&A over saved data ("How much did we earn this week?")
- Edit / delete last transaction
- Custom user-defined categories (income & expense)
- Robust handling of incomplete / ambiguous input — never silent fail, never crash

### Part 2 — Web Dashboard (multi-page)
- **Overview page** — total income/expense/net for current period, period-over-period comparison, recent activity, **quick-add form**
- **Transactions page** — list, filters (date range / category / type), search, inline edit & delete
- **Analytics page** — charts and breakdowns (presentation choice is ours)
- **Categories management page**
- Real-time sync with bot data
- **Onboarding / empty-state** experience for first-time users
- Polished, intentional, trustworthy UI (the spec explicitly warns against generic templates)

### Cross-cutting
- Multi-tenant (company-scoped) data model — multiple team members per company
- Multi-language (Uzbek primary, Russian, English) — implied by Uzbek SMB context
- Currency handling for **UZS** (Uzbekistani so'm) — large numbers, no decimal usage in practice
- Authentication: link Telegram users to dashboard accounts
- One bonus feature of our choice (heavily weighted in evaluation)

### Tech Stack (per spec)
- Laravel **12** (spec says "ilg'or" / latest)
- Telegram Bot SDK: `irazasyed/telegram-bot-sdk`
- OpenAI API (Whisper for STT, plus likely GPT for intent/Q&A)
- PostgreSQL
- Redis (for queue — voice-message processing)
- Tailwind CSS (suggested) or developer's preferred templating

## 4. Conflicts with Spec

| Conflict | Resolution |
|----------|-----------|
| User-prompt boilerplate said "Laravel 11.x" but spec (`claude.MD`) says **Laravel 12** | Follow the **spec**. Use Laravel 12. Documented in `docs/DECISIONS.md` ADR-0001. |
| User-prompt boilerplate is generic insurance-tech context (mentions OSAGO, xalqsugurta) | The **actual product is finance-management for Uzbek SMBs**. Insurance references are stale boilerplate from a previous template. Ignored. |
| Boilerplate suggests `nwidart/laravel-modules` | Adopt it — fits the spec's natural decomposition (Auth, Companies, Transactions, Categories, Bot, Analytics, Reports). |

## 5. Recommended Changes

Since the repo is empty, "changes" = build from scratch:

1. **Keep:** `claude.MD` as the immutable product brief. Move it to `docs/SPEC.md` for clarity and create a fresh authoritative `CLAUDE.md` at the root for Claude Code context.
2. **Create:** Full Laravel 12 scaffold inside `app/` + Docker stack.
3. **Create:** `Modules/` directory with the bounded contexts listed in MASTER_PLAN.
4. **Create:** Complete `.claude/` configuration (settings, commands, agents, skills, hooks).
5. **Create:** All documentation in `docs/`.
6. **Initialize:** Git repository on first commit after Phase 1 scaffold lands.

## 6. Risk Register (initial)

| Risk | Likelihood | Impact | Mitigation |
|------|-----------|--------|------------|
| OpenAI API cost / latency for voice processing | High | Medium | Queue all Whisper jobs in Redis; cache transcripts; cap audio length |
| Ambiguous bot input causing wrong saves | High | High | Two-step confirm flow when confidence < threshold; full audit log of bot interactions |
| LLM hallucinating financial figures during Q&A | Medium | High | LLM must call tool/function that hits the DB — never free-form math; show "source" transactions in answer |
| UZS large numbers (e.g. 50,000,000) confuse users when typed | Medium | Medium | Parse `50k`, `50ming`, `50 mln` etc.; format outputs with thousand separators |
| Telegram webhook in local dev | Medium | Low | Use ngrok / cloudflared in dev; long-polling fallback |
| First-time UX feels generic | Medium | High | Dedicated onboarding flow; opinionated empty states; design system tokens before building pages |

## 7. Key Open Questions

See `docs/QUESTIONS.md`. Highest-priority decisions for the user:

1. **Bot response language default** — Uzbek (Latin)? Russian? Auto-detect from user's Telegram language?
2. **Currency** — UZS only, or multi-currency (USD/RUB) with FX?
3. **One bonus feature** — we will propose three options for you to pick.
4. **Hosting** — VPS / DigitalOcean / Railway? Affects deployment doc.
5. **OpenAI keys** — provided by you, or do we plan a self-hosted Whisper fallback?
