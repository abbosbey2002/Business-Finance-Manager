@props(['categories' => collect(), 'currency' => 'UZS'])

@php
    $income = $categories->where('type', 'income')->values();
    $expense = $categories->where('type', 'expense')->values();
    $locale = app()->getLocale();
    $payload = [
        'income' => $income->map(fn ($c) => [
            'id' => (int) $c->id,
            'name' => $c->localizedName($locale),
            'color' => $c->color ?? '#10b981',
        ])->all(),
        'expense' => $expense->map(fn ($c) => [
            'id' => (int) $c->id,
            'name' => $c->localizedName($locale),
            'color' => $c->color ?? '#f04438',
        ])->all(),
    ];
@endphp

<div x-cloak x-show="open"
     x-transition.opacity.duration.150ms
     class="fixed inset-0 z-50 flex items-center justify-center px-4"
     @keydown.escape.window="close()"
     role="dialog"
     aria-modal="true"
     aria-labelledby="quick-add-title">

    {{-- Backdrop --}}
    <div class="absolute inset-0 bg-gray-900/50 backdrop-blur-[2px] dark:bg-black/60"
         @click="close()"></div>

    {{-- Panel --}}
    <div x-cloak x-show="open"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 translate-y-2 scale-[0.98]"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         class="relative w-full max-w-md rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">

        <header class="flex items-start justify-between border-b border-gray-100 px-6 py-4 dark:border-gray-800">
            <div>
                <h2 id="quick-add-title" class="text-base font-semibold text-gray-900 dark:text-white">
                    {{ __('dashboard::dashboard.transactions.modal.title') }}
                </h2>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    {!! __('dashboard::dashboard.transactions.modal.subtitle') !!}
                </p>
            </div>
            <button type="button" @click="close()"
                    class="rounded-md p-1 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 focus:outline-none focus:ring-2 focus:ring-brand-500/30 dark:hover:bg-gray-800 dark:hover:text-gray-200"
                    aria-label="Close">
                <x-dashboard::icon name="close" class="h-4 w-4" />
            </button>
        </header>

        <form @submit.prevent="submit()" class="px-6 py-5 space-y-4">
            {{-- Type segmented control --}}
            <div class="grid grid-cols-2 gap-2 rounded-xl bg-gray-100 p-1 dark:bg-gray-800">
                <button type="button"
                        @click="setType('expense')"
                        :class="type === 'expense'
                            ? 'bg-white text-rose-600 shadow-theme-xs dark:bg-gray-900 dark:text-rose-400'
                            : 'text-gray-500 hover:text-gray-700 dark:text-gray-400'"
                        class="rounded-lg py-2 text-sm font-medium transition">
                    − {{ __('dashboard::dashboard.transactions.modal.type_expense') }}
                </button>
                <button type="button"
                        @click="setType('income')"
                        :class="type === 'income'
                            ? 'bg-white text-emerald-600 shadow-theme-xs dark:bg-gray-900 dark:text-emerald-400'
                            : 'text-gray-500 hover:text-gray-700 dark:text-gray-400'"
                        class="rounded-lg py-2 text-sm font-medium transition">
                    + {{ __('dashboard::dashboard.transactions.modal.type_income') }}
                </button>
            </div>

            {{-- Amount --}}
            <div>
                <label for="qa-amount" class="block text-xs font-medium text-gray-500 dark:text-gray-400">
                    {{ __('dashboard::dashboard.transactions.modal.amount') }}
                </label>
                <div class="mt-1.5 relative">
                    <input id="qa-amount" name="amount"
                           x-ref="amountInput"
                           x-model="amount"
                           type="text"
                           inputmode="decimal"
                           autocomplete="off"
                           placeholder="{{ __('dashboard::dashboard.transactions.modal.amount_placeholder') }}"
                           class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 pr-14 text-lg font-semibold text-gray-900 shadow-theme-xs transition focus:border-brand-500 focus:outline-none focus:ring-4 focus:ring-brand-500/12 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    <span class="absolute inset-y-0 right-3 flex items-center text-xs font-medium uppercase tracking-wide text-gray-400">
                        {{ $currency }}
                    </span>
                </div>
            </div>

            {{-- Category --}}
            <div>
                <label for="qa-category" class="block text-xs font-medium text-gray-500 dark:text-gray-400">
                    {{ __('dashboard::dashboard.transactions.modal.category') }}
                </label>
                <select id="qa-category" x-model.number="categoryId"
                        class="mt-1.5 w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-theme-xs transition focus:border-brand-500 focus:outline-none focus:ring-4 focus:ring-brand-500/12 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    <template x-for="cat in categories[type]" :key="cat.id">
                        <option :value="cat.id" x-text="cat.name"></option>
                    </template>
                </select>
            </div>

            {{-- Note --}}
            <div>
                <label for="qa-note" class="block text-xs font-medium text-gray-500 dark:text-gray-400">
                    {{ __('dashboard::dashboard.transactions.modal.note') }}
                </label>
                <input id="qa-note" type="text" x-model="note" maxlength="500"
                       placeholder="{{ __('dashboard::dashboard.transactions.modal.note_placeholder') }}"
                       class="mt-1.5 w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-theme-xs transition focus:border-brand-500 focus:outline-none focus:ring-4 focus:ring-brand-500/12 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
            </div>

            {{-- Date --}}
            <div>
                <label for="qa-date" class="block text-xs font-medium text-gray-500 dark:text-gray-400">
                    {{ __('dashboard::dashboard.transactions.modal.date') }}
                </label>
                <input id="qa-date" type="date" x-model="occurredOn"
                       class="mt-1.5 w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-theme-xs transition focus:border-brand-500 focus:outline-none focus:ring-4 focus:ring-brand-500/12 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
            </div>

            {{-- Error --}}
            <p x-show="error" x-text="error"
               class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300"></p>

            {{-- Actions --}}
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" @click="close()"
                        class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 focus:outline-none focus:ring-4 focus:ring-gray-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">
                    {{ __('dashboard::dashboard.common.cancel') }}
                </button>
                <button type="submit" :disabled="loading"
                        :class="type === 'income' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-brand-500 hover:bg-brand-600'"
                        class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium text-white shadow-theme-xs transition focus:outline-none focus:ring-4 focus:ring-brand-500/25 disabled:opacity-60">
                    <svg x-show="loading" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
                        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2.5" opacity="0.3"/>
                        <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
                    </svg>
                    <span x-text="loading ? '{{ __('dashboard::dashboard.common.loading') }}' : '{{ __('dashboard::dashboard.transactions.modal.submit') }}'"></span>
                </button>
            </div>
        </form>
    </div>
</div>

@once
@push('scripts')
<script>
    window.QuickAddData = @json($payload);
</script>
@endpush
@endonce
