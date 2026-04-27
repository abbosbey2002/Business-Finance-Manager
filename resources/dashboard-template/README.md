# Dashboard Template — TailAdmin

This directory holds the upstream TailAdmin Free template (Tailwind CSS 4 + Alpine.js + ApexCharts/Chart.js + FullCalendar). It is the **source of truth** for our dashboard's visual language.

## What is here

- `tailadmin/` — clean upstream copy of [TailAdmin Free Tailwind Dashboard](https://github.com/TailAdmin/tailadmin-free-tailwind-dashboard-template) v2.0.1.
- License: MIT (see `tailadmin/LICENSE`).

**Treat `tailadmin/` as a vendored dependency — do not edit it.** When upstream releases a new version, replace the whole folder.

## Why TailAdmin

- Tailwind 4 — matches our preferred utility-first frontend stack (ADR-0004 superseded).
- MIT — no licensing surprises.
- Multi-page demo already covers our needs:
  | TailAdmin page | Maps to in our app |
  |---|---|
  | `index.html` | Overview page (KPIs, charts, recent activity) |
  | `basic-tables.html` | Transactions list with filters |
  | `bar-chart.html`, `line-chart.html` | Analytics page |
  | `form-elements.html` | Quick-add transaction form, settings forms |
  | `profile.html` | Company settings, member management |
  | `signin.html`, `signup.html` | Auth pages |
  | `calendar.html` | Forecast / cash-flow projection (bonus feature) |
  | `alerts.html`, `badge.html` | Toast/alert system, status pills |
- Active maintenance (last push 2025-12-30 at time of vendoring).
- Includes ApexCharts, Chart.js, FullCalendar, Flatpickr — everything a finance dashboard needs.

## How it gets wired into the Laravel app (Phase 1+)

When Laravel is scaffolded, we will:

1. Copy `tailadmin/src/css/style.css` and `tailadmin/src/js/index.js` (and `js/components/`) into our Laravel `resources/css/` and `resources/js/` directories as the starting point of our Vite-built bundle.
2. Translate the static HTML pages into Blade templates under `Modules/Dashboard/Resources/views/`:
   - Extract the `<aside>` sidebar and `<header>` topbar into `layouts/app.blade.php`.
   - Each page becomes `pages/{name}.blade.php` extending the layout.
   - Repeated UI fragments become Blade components in `views/components/`.
3. Replace static placeholder data in the templates with real Eloquent data via controllers.
4. Wire forms to Laravel routes (CSRF, validation, error display).
5. Localize all visible strings via `__('dashboard.…')` — TailAdmin ships English-only.
6. Bring our brand: replace TailAdmin's logo, primary color, and font to match our identity (decided in Phase 6 design pass).

The `dashboard-page` skill (`.claude/skills/dashboard-page/SKILL.md`) encodes the conversion pattern in detail — follow it when porting a TailAdmin page into Blade.

## What we keep, what we replace

| Keep | Replace |
|------|---------|
| Layout primitives (sidebar, topbar, cards, tables, buttons) | TailAdmin's brand colors → our finance brand palette |
| Form elements styling | TailAdmin's logo / favicon → our app's |
| Chart configurations and color tokens | English placeholder copy → Uzbek/Russian/English |
| Alpine.js interaction patterns (dropdowns, modals) | Hard-coded sample data → live data from controllers |
| Dark mode toggle (already implemented) | Demo links/anchors → real route names |

## Reference pages to open when designing

When building a new dashboard feature, open the matching upstream HTML in your browser first to see the pattern:

```bash
# After Phase 1 Docker stack is up
open resources/dashboard-template/tailadmin/src/index.html
```

The static HTML works without any build step — just open in a browser.

## Updating to a newer TailAdmin

```bash
rm -rf resources/dashboard-template/tailadmin
curl -sL https://github.com/TailAdmin/tailadmin-free-tailwind-dashboard-template/archive/refs/heads/main.tar.gz \
  | tar -xz -C resources/dashboard-template
mv resources/dashboard-template/tailadmin-free-tailwind-dashboard-template-main \
   resources/dashboard-template/tailadmin
```

After updating, re-run the visual-regression checklist in `docs/MASTER_PLAN.md` Phase 6.
