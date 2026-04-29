<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      x-data
      :class="$persist(false).as('darkMode') ? 'dark' : ''"
      x-init="$watch('$store.theme.dark', v => document.documentElement.classList.toggle('dark', v))">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 font-outfit text-gray-800 antialiased dark:bg-gray-950 dark:text-gray-200">

@php
    /** @var \App\Models\User|null $user */
    $user = auth()->user();
    $hasCompany = $user?->currentCompany !== null;
@endphp

<div class="flex min-h-screen"
     x-data="{
        sidebarOpen: false,
        toasts: [],
        showToast(type, message, action) {
            const id = Date.now() + Math.random();
            this.toasts.push({ id, type, message, action });
            setTimeout(() => this.dismissToast(id), action ? 8000 : 4000);
        },
        dismissToast(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        },
     }"
     @toast.window="showToast($event.detail.type || 'success', $event.detail.message, $event.detail.action || null)">

    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-30 w-64 -translate-x-full transform border-r border-gray-200 bg-white transition-transform duration-200 lg:relative lg:translate-x-0 dark:border-gray-800 dark:bg-gray-900"
           :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">
        <div class="flex h-16 items-center gap-3 border-b border-gray-100 px-6 dark:border-gray-800">
            <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-theme-sm">
                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none">
                    <path d="M5 19V5l7 4 7-4v14" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </span>
            <div class="leading-tight">
                <span class="block text-sm font-semibold text-gray-900 dark:text-white">{{ config('app.name') }}</span>
                <span class="block text-[10px] uppercase tracking-wider text-gray-400">Finance</span>
            </div>
        </div>

        @if ($hasCompany)
            <div class="px-4 pt-4 pb-2">
                <p class="text-[10px] font-medium uppercase tracking-wider text-gray-400">
                    {{ $user->currentCompany->name }}
                </p>
            </div>
        @endif

        <nav class="space-y-0.5 p-4 pt-1">
            @php
                $items = [
                    ['route' => 'dashboard.overview', 'label' => __('dashboard::dashboard.nav.overview'), 'icon' => 'overview'],
                    ['route' => 'dashboard.transactions.index', 'label' => __('dashboard::dashboard.nav.transactions'), 'icon' => 'transactions'],
                    ['route' => 'dashboard.analytics', 'label' => __('dashboard::dashboard.nav.analytics'), 'icon' => 'analytics'],
                    ['route' => 'dashboard.forecast', 'label' => __('dashboard::dashboard.nav.forecast'), 'icon' => 'forecast'],
                    ['route' => 'dashboard.categories', 'label' => __('dashboard::dashboard.nav.categories'), 'icon' => 'categories'],
                    ['route' => 'dashboard.settings', 'label' => __('dashboard::dashboard.nav.settings'), 'icon' => 'settings'],
                ];
            @endphp

            @foreach ($items as $item)
                @php $active = request()->routeIs($item['route']); @endphp
                <a href="{{ route($item['route']) }}"
                   class="group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-brand-500/30
                          {{ $active
                                ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-300'
                                : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800/70 dark:hover:text-white' }}">
                    <x-dashboard::icon :name="$item['icon']"
                                       class="h-5 w-5 {{ $active ? 'text-brand-600 dark:text-brand-400' : 'text-gray-400 group-hover:text-gray-600 dark:text-gray-500 dark:group-hover:text-gray-300' }}" />
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="absolute inset-x-0 bottom-0 border-t border-gray-100 px-4 py-3 dark:border-gray-800">
            <div class="flex items-center justify-between text-xs text-gray-400">
                <span>v1.0</span>
                <span>{{ \Carbon\Carbon::now()->isoFormat('D MMM') }}</span>
            </div>
        </div>
    </aside>

    {{-- Mobile overlay --}}
    <div x-show="sidebarOpen" x-cloak
         @click="sidebarOpen = false"
         class="fixed inset-0 z-20 bg-gray-900/40 lg:hidden"></div>

    {{-- Main column --}}
    <div class="flex min-w-0 flex-1 flex-col">
        {{-- Topbar --}}
        <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-gray-200 bg-white/95 px-4 backdrop-blur lg:px-8 dark:border-gray-800 dark:bg-gray-900/95">
            <div class="flex items-center gap-3">
                <button class="rounded-md p-2 text-gray-500 transition hover:bg-gray-100 lg:hidden dark:hover:bg-gray-800"
                        @click="sidebarOpen = !sidebarOpen"
                        aria-label="Toggle sidebar">
                    <x-dashboard::icon name="menu" />
                </button>

                <div class="hidden lg:block">
                    @if ($hasCompany)
                        <p class="text-xs uppercase tracking-wider text-gray-400">
                            {{ __('dashboard::dashboard.settings.company') }}
                        </p>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">
                            {{ $user->currentCompany->name }}
                        </p>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-2">
                {{-- Quick add --}}
                @if ($hasCompany)
                    <button type="button"
                            @click="$dispatch('quick-add:open')"
                            class="hidden sm:inline-flex items-center gap-2 rounded-lg bg-brand-500 px-3.5 py-2 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-500/25">
                        <x-dashboard::icon name="plus" class="h-4 w-4" />
                        {{ __('dashboard::dashboard.nav.quick_add') }}
                    </button>
                    <button type="button"
                            @click="$dispatch('quick-add:open')"
                            class="sm:hidden inline-flex items-center justify-center rounded-lg bg-brand-500 p-2 text-white"
                            aria-label="{{ __('dashboard::dashboard.nav.quick_add') }}">
                        <x-dashboard::icon name="plus" class="h-4 w-4" />
                    </button>
                @endif

                {{-- Locale switcher --}}
                <div class="hidden md:flex items-center rounded-lg border border-gray-200 bg-white p-0.5 text-xs dark:border-gray-700 dark:bg-gray-900">
                    @foreach (['uz', 'ru', 'en'] as $locale)
                        <a href="?lang={{ $locale }}"
                           class="rounded-md px-2 py-1 transition
                                  {{ app()->getLocale() === $locale
                                        ? 'bg-gray-100 font-semibold text-gray-900 dark:bg-gray-800 dark:text-white'
                                        : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white' }}">
                            {{ strtoupper($locale) }}
                        </a>
                    @endforeach
                </div>

                {{-- Dark mode toggle --}}
                <button type="button"
                        x-data="{ dark: $persist(false).as('darkMode') }"
                        @click="dark = !dark; document.documentElement.classList.toggle('dark', dark)"
                        x-init="document.documentElement.classList.toggle('dark', dark)"
                        class="rounded-lg border border-gray-200 bg-white p-2 text-gray-500 transition hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand-500/30 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:hover:text-white"
                        aria-label="Toggle theme">
                    <template x-if="!dark"><x-dashboard::icon name="moon" class="h-4 w-4" /></template>
                    <template x-if="dark"><x-dashboard::icon name="sun" class="h-4 w-4" /></template>
                </button>

                @auth
                    <div class="ml-2 hidden md:flex items-center gap-2 border-l border-gray-200 pl-3 dark:border-gray-700">
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-50 text-xs font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                            {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                        </div>
                        <div class="leading-tight">
                            <p class="text-xs font-semibold text-gray-900 dark:text-white">{{ $user->name }}</p>
                            <form method="POST" action="{{ route('auth.logout') }}">
                                @csrf
                                <button type="submit" class="text-[11px] text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
                                    {{ __('dashboard::dashboard.nav.logout') }}
                                </button>
                            </form>
                        </div>
                    </div>
                @endauth
            </div>
        </header>

        {{-- Page body --}}
        <main class="flex-1 px-4 py-8 lg:px-8">
            @yield('content')
        </main>
    </div>

    {{-- Quick-add modal (only when a company exists) --}}
    @if ($hasCompany)
        <div x-data="quickAdd()"
             @quick-add:open.window="openWithDefault($event.detail?.type, $event.detail?.categoryId)">
            <x-dashboard::quick-add :categories="$user->currentCompany ? app(\Modules\Category\Services\Contracts\CategoryService::class)->forCompany($user->currentCompany) : collect()"
                                    :currency="$user->currentCompany?->default_currency ?? 'UZS'" />
        </div>
    @endif

    {{-- Toasts --}}
    <div class="pointer-events-none fixed bottom-6 right-6 z-50 flex flex-col gap-2">
        <template x-for="toast in toasts" :key="toast.id">
            <div x-transition.opacity.duration.200ms
                 class="pointer-events-auto flex max-w-sm items-start gap-3 rounded-xl border bg-white px-4 py-3 shadow-theme-lg dark:bg-gray-900"
                 :class="{
                    'border-emerald-200 dark:border-emerald-500/30': toast.type === 'success',
                    'border-rose-200 dark:border-rose-500/30': toast.type === 'error',
                    'border-gray-200 dark:border-gray-700': toast.type === 'info',
                 }">
                <div class="mt-0.5 flex h-6 w-6 items-center justify-center rounded-full"
                     :class="{
                        'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-300': toast.type === 'success',
                        'bg-rose-50 text-rose-600 dark:bg-rose-500/20 dark:text-rose-300': toast.type === 'error',
                        'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300': toast.type === 'info',
                     }">
                    <svg x-show="toast.type === 'success'" viewBox="0 0 24 24" class="h-3.5 w-3.5" fill="none"><path d="m5 12 5 5L20 7" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <svg x-show="toast.type === 'error'" viewBox="0 0 24 24" class="h-3.5 w-3.5" fill="none"><path d="M12 9v4m0 3v.5M3.5 19h17L12 3.5 3.5 19Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <svg x-show="toast.type === 'info'" viewBox="0 0 24 24" class="h-3.5 w-3.5" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2"/><path d="M12 8v.5M12 11v5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                </div>
                <div class="flex-1">
                    <p class="text-sm font-medium text-gray-900 dark:text-white" x-text="toast.message"></p>
                    <button x-show="toast.action"
                            @click="toast.action.handler(); dismissToast(toast.id)"
                            class="mt-1 text-xs font-semibold text-brand-600 transition hover:text-brand-700 dark:text-brand-400"
                            x-text="toast.action?.label">
                    </button>
                </div>
                <button @click="dismissToast(toast.id)"
                        class="text-gray-400 hover:text-gray-700 dark:hover:text-gray-200"
                        aria-label="Close">
                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none"><path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                </button>
            </div>
        </template>
    </div>
</div>

{{-- Page-level scripts (charts, custom Alpine components) --}}
@stack('scripts')

{{-- Quick-add Alpine component --}}
@if ($hasCompany)
<script>
    function quickAdd() {
        const data = window.QuickAddData || { income: [], expense: [] };
        const today = new Date().toISOString().slice(0, 10);
        return {
            open: false,
            type: 'expense',
            amount: '',
            categoryId: null,
            note: '',
            occurredOn: today,
            loading: false,
            error: '',
            categories: data,

            init() {
                window.addEventListener('quick-add:open', (e) => this.openWithDefault(e.detail?.type, e.detail?.categoryId));
            },
            openWithDefault(type, categoryId) {
                this.error = '';
                this.amount = '';
                this.note = '';
                this.occurredOn = today;
                this.type = type === 'income' ? 'income' : 'expense';
                const list = this.categories[this.type];
                this.categoryId = categoryId ?? (list[0]?.id ?? null);
                this.open = true;
                this.$nextTick(() => this.$refs.amountInput?.focus());
            },
            close() {
                this.open = false;
            },
            setType(t) {
                this.type = t;
                const list = this.categories[t];
                if (!list.find(c => c.id === this.categoryId)) {
                    this.categoryId = list[0]?.id ?? null;
                }
            },
            async submit() {
                if (this.loading) return;
                if (!this.amount || !this.categoryId) {
                    this.error = "{{ __('dashboard::dashboard.errors.invalid_amount') }}";
                    return;
                }
                this.loading = true;
                this.error = '';
                try {
                    const res = await fetch("{{ route('dashboard.transactions.store') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({
                            type: this.type,
                            category_id: this.categoryId,
                            amount: this.amount,
                            note: this.note || null,
                            occurred_on: this.occurredOn,
                        }),
                    });
                    const json = await res.json();
                    if (!res.ok || !json.ok) {
                        this.error = json.message || "{{ __('dashboard::dashboard.common.error_generic') }}";
                        this.loading = false;
                        return;
                    }
                    this.open = false;
                    this.loading = false;
                    window.dispatchEvent(new CustomEvent('toast', {
                        detail: { type: 'success', message: json.message }
                    }));
                    // Soft refresh so the new row shows up.
                    setTimeout(() => window.location.reload(), 350);
                } catch (e) {
                    this.error = "{{ __('dashboard::dashboard.common.error_generic') }}";
                    this.loading = false;
                }
            },
        };
    }
</script>
@endif

</body>
</html>
