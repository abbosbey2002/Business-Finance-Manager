---
name: dashboard-page
description: Port a TailAdmin HTML page into a Blade view under Modules/Dashboard, wire it to a controller and real data, and follow the project's four-state UX rule. Trigger when adding any dashboard page, widget, modal, or form (Overview, Transactions, Analytics, Categories, Settings, Onboarding, Forecast).
---

# Add a dashboard page (Blade + TailAdmin)

Per ADR-0009, the dashboard is built with **Blade + Tailwind 4 + Alpine.js**, seeded from the **TailAdmin Free** template vendored at `resources/dashboard-template/tailadmin/`. Per ADR-0010, there is **no Reverb / no real-time** — pages render on full reload.

The visual quality bar is the spec's hardest requirement. The four-state rule below is non-negotiable.

## The four-state rule

Every page (and every widget on every page) handles four states explicitly:

1. **Loading** — first request only ever returns rendered HTML, so "loading" applies to async fetches (search, filter changes via HTMX/Alpine). Use a skeleton matching the filled layout.
2. **Empty** — no data → designed empty state with icon, one-sentence explanation, primary CTA. Never a blank table.
3. **Error** — controller exception or failed sub-action → human message in a TailAdmin alert component, plus a retry/back link.
4. **Filled** — the real content.

Skeletons must match the filled layout exactly so the layout doesn't jump.

## Workflow — porting a TailAdmin page into Blade

### 1. Pick the source

Open the TailAdmin reference page in your browser (no build needed):

```bash
open resources/dashboard-template/tailadmin/src/index.html              # → Overview
open resources/dashboard-template/tailadmin/src/basic-tables.html       # → Transactions
open resources/dashboard-template/tailadmin/src/line-chart.html         # → Analytics
open resources/dashboard-template/tailadmin/src/form-elements.html      # → Quick-add / settings forms
open resources/dashboard-template/tailadmin/src/profile.html            # → Company settings
open resources/dashboard-template/tailadmin/src/calendar.html           # → Forecast (bonus)
```

Copy the page's `<main>` content into your Blade view. The sidebar and topbar already live in `layouts/app.blade.php` (extracted once during Phase 1).

### 2. Generate the controller, route, view

```bash
make shell
php artisan module:make-controller TransactionsController Dashboard --plain
```

Files to create / edit:

```
Modules/Dashboard/
├── Http/Controllers/TransactionsController.php
├── Routes/web.php                                  # add the route
└── Resources/views/pages/transactions.blade.php
```

### 3. Controller skeleton

The controller is **thin**. Business logic lives in Service contracts (see `module-new` skill).

```php
// Modules/Dashboard/Http/Controllers/TransactionsController.php
namespace Modules\Dashboard\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Transaction\Services\Contracts\TransactionService;
use Modules\Category\Services\Contracts\CategoryService;

final class TransactionsController
{
    public function __construct(
        private TransactionService $transactions,
        private CategoryService $categories,
    ) {}

    public function index(Request $request): View
    {
        $company = $request->user()->currentCompany;

        $filters = $request->validate([
            'search' => 'nullable|string|max:100',
            'type' => 'nullable|in:income,expense',
            'category_id' => 'nullable|integer|exists:categories,id',
            'range' => 'nullable|in:today,this_week,this_month,last_month,this_quarter,this_year,custom',
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
        ]);

        return view('dashboard::pages.transactions', [
            'transactions' => $this->transactions->paginateForCompany($company, $filters, perPage: 25),
            'categories' => $this->categories->forCompany($company),
            'filters' => $filters,
        ]);
    }

    public function destroy(Request $request, int $id)
    {
        $tx = $this->transactions->findForCompanyOrFail($request->user()->currentCompany, $id);
        $this->authorize('delete', $tx);
        $this->transactions->delete($tx, actor: $request->user());

        return back()->with('toast', [
            'type' => 'success',
            'message' => __('dashboard.transactions.deleted'),
        ]);
    }
}
```

Notes:
- **Validation lives on the controller** for query strings; for forms use a dedicated `FormRequest`.
- **Authorization** is explicit on every state-mutating action. Tenancy is handled by `findForCompanyOrFail` plus the global `CompanyScope`.
- **Filters are GET parameters** — refresh-friendly, shareable, browser-back-friendly. Keep them in the URL.

### 4. Blade view skeleton

The Blade view extends the TailAdmin-derived layout and applies the four-state rule:

```blade
{{-- Modules/Dashboard/Resources/views/pages/transactions.blade.php --}}
@extends('dashboard::layouts.app')

@section('title', __('dashboard.transactions.title'))

@section('content')
    <x-dashboard::page-header
        :title="__('dashboard.transactions.title')"
        :subtitle="__('dashboard.transactions.subtitle')">
        <x-slot name="actions">
            <x-dashboard::button
                x-data
                @click="$dispatch('open-quick-add')"
                variant="primary">
                {{ __('dashboard.actions.quick_add') }}
            </x-dashboard::button>
        </x-slot>
    </x-dashboard::page-header>

    {{-- Filters — submit on change, GET so URL syncs --}}
    <x-dashboard::card class="mt-6">
        <form method="GET" action="{{ route('dashboard.transactions.index') }}"
              x-data
              x-on:change.debounce.300ms="$el.requestSubmit()"
              class="grid grid-cols-1 gap-4 md:grid-cols-4">
            <x-dashboard::form.search
                name="search"
                :value="$filters['search'] ?? ''"
                :placeholder="__('dashboard.transactions.search_placeholder')" />

            <x-dashboard::form.select
                name="type"
                :options="[
                    '' => __('dashboard.filters.all_types'),
                    'income' => __('dashboard.types.income'),
                    'expense' => __('dashboard.types.expense'),
                ]"
                :selected="$filters['type'] ?? null" />

            <x-dashboard::form.select
                name="category_id"
                :options="['' => __('dashboard.filters.all_categories')] + $categories->pluck('name', 'id')->all()"
                :selected="$filters['category_id'] ?? null" />

            <x-dashboard::form.range-picker
                name="range"
                :selected="$filters['range'] ?? 'this_month'" />
        </form>
    </x-dashboard::card>

    {{-- Body — four-state --}}
    <x-dashboard::card class="mt-6" padding="none">
        @if ($transactions->isEmpty() && empty(array_filter($filters)))
            <x-dashboard::empty-state
                icon="banknotes"
                :title="__('dashboard.transactions.empty.title')"
                :description="__('dashboard.transactions.empty.description')"
                :primary-cta="__('dashboard.transactions.empty.cta')"
                primary-cta-event="open-quick-add" />
        @elseif ($transactions->isEmpty())
            <x-dashboard::empty-state
                icon="funnel"
                :title="__('dashboard.transactions.no_results.title')"
                :description="__('dashboard.transactions.no_results.description')"
                :secondary-cta="__('dashboard.actions.clear_filters')"
                :secondary-cta-href="route('dashboard.transactions.index')" />
        @else
            <x-dashboard::transactions-table :rows="$transactions" />
            <div class="border-t border-zinc-100 p-4">
                {{ $transactions->withQueryString()->links('dashboard::components.pagination') }}
            </div>
        @endif
    </x-dashboard::card>
@endsection
```

### 5. Reusable Blade components — extract once, use everywhere

When porting TailAdmin markup, do not repeat HTML. Extract patterns into `Modules/Dashboard/Resources/views/components/`:

```
components/
├── page-header.blade.php       # Title + subtitle + actions slot
├── card.blade.php              # White surface, rounded, shadow, padding variants
├── button.blade.php            # Primary / secondary / danger variants, with loading state
├── empty-state.blade.php       # Icon, title, description, primary + secondary CTA
├── alert.blade.php             # info / success / warning / error
├── badge.blade.php             # Status pills
├── stat-card.blade.php         # KPI tile (label, value, delta vs previous period)
├── transactions-table.blade.php
├── pagination.blade.php
├── modal.blade.php             # Alpine-powered, dispatch-based open
└── form/
    ├── input.blade.php
    ├── search.blade.php
    ├── select.blade.php
    ├── range-picker.blade.php  # Flatpickr — already in TailAdmin
    └── money-input.blade.php   # Parses "50k", "50 ming" client-side
```

Each component's source is a TailAdmin snippet, refactored once with `@props(...)` and slot support.

### 6. Forms

Use Form Requests for validation. Show errors via the TailAdmin `alerts.html` pattern:

```blade
@if ($errors->any())
    <x-dashboard::alert variant="error" class="mb-6">
        <ul class="list-disc pl-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </x-dashboard::alert>
@endif
```

Money inputs are special: the `MoneyInput` component captures the user's typing, parses via JS (`50k → 50000`), and submits a hidden `amount_minor` field as a clean integer. The server re-parses defensively via `Money::parse()`.

### 7. Charts (Analytics page)

TailAdmin ships ApexCharts and Chart.js. Pattern for embedding a chart:

```blade
{{-- Pass JSON data to the front-end via @json --}}
<div
    x-data="cashflowChart(@js($cashflowSeries))"
    x-init="render()"
    class="h-80"
    id="chart-cashflow"></div>

@push('scripts')
<script>
    function cashflowChart(series) {
        return {
            chart: null,
            render() {
                this.chart = new ApexCharts(document.getElementById('chart-cashflow'), {
                    chart: { type: 'line', height: 320, toolbar: { show: false } },
                    series: [{ name: 'Net', data: series }],
                    stroke: { curve: 'smooth', width: 2 },
                    // ...other options pulled from TailAdmin's line-chart.html
                });
                this.chart.render();
            },
        };
    }
</script>
@endpush
```

Always:
- Format money on the chart axis using a `formatter:` option that pre-formats minor units to display strings.
- Localize legend labels.
- Provide an empty state for the chart container too — never just an empty `<canvas>`.

### 8. Modals (e.g. quick-add)

TailAdmin's modal pattern is Alpine-based. Keep modals as separate Blade views included once in the layout, opened via custom events:

```blade
{{-- layouts/app.blade.php --}}
@include('dashboard::modals.quick-add')

{{-- somewhere in any view --}}
<button x-data @click="$dispatch('open-quick-add')">+ Add</button>
```

The modal listens for its open event:

```html
<div x-data="{ open: false }"
     x-on:open-quick-add.window="open = true"
     x-show="open"
     x-cloak
     class="fixed inset-0 z-50 ...">
    ...
</div>
```

### 9. Localization

Three locales always (`uz`, `ru`, `en`) — see `Modules/Dashboard/Resources/lang/`. Empty-state copy is **product copy**, not "No data found":

```php
// Resources/lang/uz/dashboard.php
'transactions' => [
    'empty' => [
        'title' => "Bu yerda hali tranzaksiya yo'q",
        'description' => "Telegram botingiz orqali yoki \"Tezkor qo'shish\" tugmasi bilan birinchi tranzaksiyangizni qayd eting.",
        'cta' => "Tezkor qo'shish",
    ],
],
```

Russian translations — remember Russian is ~30% longer; preview the layout in `?lang=ru`.

### 10. Testing the page

A page test asserts: route works, view renders, key data is shown, key copy is shown, tenancy holds.

```php
test('transactions page lists rows for the user company', function () {
    $user = loginAsCompanyOwner();
    Transaction::factory()->count(3)->expense()->for($user->currentCompany)->create();

    $this->get(route('dashboard.transactions.index'))
        ->assertOk()
        ->assertViewIs('dashboard::pages.transactions')
        ->assertSee(__('dashboard.transactions.title'))
        ->assertViewHas('transactions', fn ($p) => $p->total() === 3);
});

test('transactions page shows empty state for new user', function () {
    loginAsCompanyOwner();

    $this->get(route('dashboard.transactions.index'))
        ->assertOk()
        ->assertSee(__('dashboard.transactions.empty.title'));
});

test('transactions page does not leak across companies', function () {
    $alice = loginAsCompanyOwner();
    $bobsCompany = Company::factory()->create();
    Transaction::factory()->expense()->for($bobsCompany)->create(['note' => 'BOB-SECRET']);

    $this->get(route('dashboard.transactions.index'))
        ->assertOk()
        ->assertDontSee('BOB-SECRET');
});

test('filtered transactions update on type filter', function () {
    $user = loginAsCompanyOwner();
    Transaction::factory()->expense()->for($user->currentCompany)->count(3)->create();
    Transaction::factory()->income()->for($user->currentCompany)->count(2)->create();

    $this->get(route('dashboard.transactions.index', ['type' => 'income']))
        ->assertViewHas('transactions', fn ($p) => $p->total() === 2);
});
```

### 11. Manual UX checklist before merging

Open the page in dev and verify:

- [ ] Renders in <500ms on the demo seed (Telescope: queries tab).
- [ ] Empty state has icon, copy, and CTA — no blank `<table>`.
- [ ] Filter state persists in the URL — refresh and back-button work.
- [ ] Money amounts use thousand separators (`50 000 so'm`, not `50000`).
- [ ] Tab order through interactive elements is logical; visible focus rings everywhere.
- [ ] Mobile (375px) renders without horizontal scroll. TailAdmin's sidebar collapses on mobile — verify.
- [ ] Toasts (success/error after a mutation) appear and dismiss correctly.
- [ ] Page renders correctly in `?lang=uz`, `?lang=ru`, `?lang=en`.
- [ ] Dark mode toggle still works — TailAdmin ships dark mode; verify your new component honors `dark:` variants.

## Don't do this

- ❌ Add Livewire. ADR-0009 is explicit. If you need interactivity, use Alpine + Blade components, or a server round-trip with HTMX.
- ❌ Add Reverb / Echo / Pusher / WebSockets. ADR-0010 is explicit. Page reload is the refresh model.
- ❌ Hard-code Tailwind class strings inside controllers. All visual choices live in Blade.
- ❌ Inline `<style>` blocks. Tailwind only; if a one-off is truly needed, add it to `resources/css/style.css` with a comment.
- ❌ Hard-code Uzbek/English/Russian strings in Blade — always use `__('dashboard.…')`.
- ❌ Render tables without empty / loading / error variants. Three-out-of-four is not the rule.
- ❌ Break the design system by re-styling buttons/inputs ad hoc. Use `<x-dashboard::button>`, `<x-dashboard::form.input>`, etc. If a new variant is genuinely needed, add it to the component, not to the page.
- ❌ Display TailAdmin's stock logo, demo links, or "Lorem Ipsum" placeholder copy. Re-skin once during Phase 6 and never look back.
- ❌ Skip the loading-skeleton on a page that has any client-side filtering. The flash of jumping content is what makes a dashboard feel cheap.
