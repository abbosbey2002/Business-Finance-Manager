@extends('dashboard::layouts.app')

@section('title', __('dashboard::dashboard.transactions.title'))

@section('content')
    <x-dashboard::page-header
        :title="__('dashboard::dashboard.transactions.title')"
        :subtitle="__('dashboard::dashboard.transactions.subtitle')">
        <x-slot:actions>
            <button type="button"
                    @click="$dispatch('quick-add:open')"
                    class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-3.5 py-2 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600">
                <x-dashboard::icon name="plus" class="h-4 w-4" />
                {{ __('dashboard::dashboard.transactions.add_button') }}
            </button>
        </x-slot:actions>
    </x-dashboard::page-header>

    {{-- Filters --}}
    <form method="GET" action="{{ route('dashboard.transactions.index') }}"
          class="mb-6 grid gap-3 rounded-2xl border border-gray-100 bg-white p-4 shadow-sm md:grid-cols-12 dark:border-gray-800 dark:bg-gray-900">
        <div class="relative md:col-span-4">
            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-gray-400">
                <x-dashboard::icon name="search" class="h-4 w-4" />
            </span>
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}"
                   placeholder="{{ __('dashboard::dashboard.transactions.table.note') }}"
                   class="w-full rounded-lg border border-gray-200 bg-white py-2 pl-9 pr-3 text-sm placeholder:text-gray-400 focus:border-brand-500 focus:outline-none focus:ring-4 focus:ring-brand-500/12 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
        </div>

        <select name="type" onchange="this.form.submit()"
                class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm focus:border-brand-500 focus:outline-none md:col-span-2 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
            <option value="">{{ __('dashboard::dashboard.transactions.filters.all_types') }}</option>
            <option value="income" @selected(($filters['type'] ?? null) === 'income')>{{ __('dashboard::dashboard.transactions.filters.income') }}</option>
            <option value="expense" @selected(($filters['type'] ?? null) === 'expense')>{{ __('dashboard::dashboard.transactions.filters.expense') }}</option>
        </select>

        <select name="category_id" onchange="this.form.submit()"
                class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm focus:border-brand-500 focus:outline-none md:col-span-3 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
            <option value="">{{ __('dashboard::dashboard.transactions.filters.all_categories') }}</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->id }}" @selected((int) ($filters['category_id'] ?? 0) === $cat->id)>
                    {{ $cat->localizedName(app()->getLocale()) }}
                </option>
            @endforeach
        </select>

        <select name="range" onchange="this.form.submit()"
                class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm focus:border-brand-500 focus:outline-none md:col-span-2 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
            <option value="">{{ __('dashboard::dashboard.transactions.filters.all') }}</option>
            <option value="today" @selected(($filters['range'] ?? null) === 'today')>{{ __('dashboard::dashboard.transactions.filters.today') }}</option>
            <option value="this_month" @selected(($filters['range'] ?? null) === 'this_month')>{{ __('dashboard::dashboard.transactions.filters.this_month') }}</option>
            <option value="last_month" @selected(($filters['range'] ?? null) === 'last_month')>{{ __('dashboard::dashboard.transactions.filters.last_month') }}</option>
            <option value="this_year" @selected(($filters['range'] ?? null) === 'this_year')>{{ __('dashboard::dashboard.transactions.filters.this_year') }}</option>
        </select>

        <div class="flex items-center gap-2 md:col-span-1">
            <button type="submit"
                    class="inline-flex w-full items-center justify-center rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">
                {{ __('dashboard::dashboard.transactions.filters.apply') }}
            </button>
        </div>

        @if (! empty(array_filter($filters)))
            <a href="{{ route('dashboard.transactions.index') }}"
               class="md:col-span-12 -mt-1 text-xs font-medium text-gray-400 hover:text-brand-500">
                ← {{ __('dashboard::dashboard.transactions.filters.reset') }}
            </a>
        @endif
    </form>

    <section x-data="txTable()"
             class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
        @if ($transactions->isEmpty())
            <x-dashboard::empty-state
                :title="__('dashboard::dashboard.transactions.empty.title')"
                :description="__('dashboard::dashboard.transactions.empty.description')"
                icon="◌">
                <x-slot:cta>
                    <button type="button"
                            @click="$dispatch('quick-add:open')"
                            class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600">
                        <x-dashboard::icon name="plus" class="h-4 w-4" />
                        {{ __('dashboard::dashboard.transactions.empty.cta') }}
                    </button>
                </x-slot:cta>
            </x-dashboard::empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-800">
                    <thead class="bg-gray-50/60 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:bg-gray-800/40 dark:text-gray-400">
                        <tr>
                            <th class="px-6 py-3">{{ __('dashboard::dashboard.transactions.table.date') }}</th>
                            <th class="px-6 py-3">{{ __('dashboard::dashboard.transactions.table.category') }}</th>
                            <th class="px-6 py-3">{{ __('dashboard::dashboard.transactions.table.note') }}</th>
                            <th class="px-6 py-3">{{ __('dashboard::dashboard.transactions.table.source') }}</th>
                            <th class="px-6 py-3 text-right">{{ __('dashboard::dashboard.transactions.table.amount') }}</th>
                            <th class="px-6 py-3 text-right">{{ __('dashboard::dashboard.transactions.table.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm dark:divide-gray-800">
                        @foreach ($transactions as $tx)
                            @php
                                $money = new \App\Support\Money((int) $tx->amount_minor, (string) $tx->currency);
                                $isExpense = $tx->type === 'expense';
                                $catName = $tx->category ? $tx->category->localizedName(app()->getLocale()) : '—';
                                $catColor = $tx->category?->color ?? '#9ca3af';
                            @endphp
                            <tr id="tx-row-{{ $tx->id }}"
                                x-show="!removedIds.includes({{ $tx->id }})"
                                class="group transition hover:bg-gray-50/60 dark:hover:bg-gray-800/40">
                                <td class="px-6 py-3 whitespace-nowrap tabular-nums text-gray-700 dark:text-gray-300">
                                    {{ \Carbon\Carbon::parse($tx->occurred_on)->isoFormat('D MMM') }}
                                    <span class="text-gray-300 dark:text-gray-600">·</span>
                                    <span class="text-xs text-gray-400">{{ \Carbon\Carbon::parse($tx->occurred_on)->isoFormat('YYYY') }}</span>
                                </td>
                                <td class="px-6 py-3">
                                    <span class="inline-flex items-center gap-2">
                                        <span class="h-2 w-2 rounded-full" style="background-color: {{ $catColor }};"></span>
                                        <span class="font-medium text-gray-900 dark:text-white">{{ $catName }}</span>
                                    </span>
                                </td>
                                <td class="px-6 py-3 max-w-[24rem] truncate text-gray-600 dark:text-gray-400">
                                    {{ $tx->note ?: '—' }}
                                </td>
                                <td class="px-6 py-3">
                                    <span class="rounded-md bg-gray-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                                        {{ __('dashboard::dashboard.common.sources.'.$tx->source) }}
                                    </span>
                                </td>
                                <td class="px-6 py-3 text-right font-semibold tabular-nums {{ $isExpense ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                    {{ $isExpense ? '−' : '+' }} {{ $money->format() }}
                                </td>
                                <td class="px-6 py-3 text-right">
                                    <button type="button"
                                            @click="remove({{ $tx->id }})"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-md text-gray-400 opacity-0 transition hover:bg-rose-50 hover:text-rose-600 group-hover:opacity-100 focus:opacity-100 focus:outline-none focus:ring-2 focus:ring-rose-500/30 dark:hover:bg-rose-500/10"
                                            :aria-label="'{{ __('dashboard::dashboard.common.delete') }}'">
                                        <x-dashboard::icon name="trash" class="h-4 w-4" />
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-gray-100 px-6 py-3 dark:border-gray-800">
                {{ $transactions->withQueryString()->links() }}
            </div>
        @endif
    </section>

    @push('scripts')
    <script>
        function txTable() {
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            return {
                removedIds: [],
                async remove(id) {
                    if (!confirm("{{ __('dashboard::dashboard.transactions.confirm_delete') }}")) return;
                    try {
                        const res = await fetch(`/dashboard/transactions/${id}`, {
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': csrf,
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        });
                        const json = await res.json();
                        if (!res.ok || !json.ok) throw new Error(json.message || 'fail');

                        this.removedIds.push(id);
                        const self = this;
                        window.dispatchEvent(new CustomEvent('toast', {
                            detail: {
                                type: 'success',
                                message: json.message,
                                action: {
                                    label: "{{ __('dashboard::dashboard.common.undo') }}",
                                    handler: () => self.restore(id),
                                },
                            },
                        }));
                    } catch (e) {
                        window.dispatchEvent(new CustomEvent('toast', {
                            detail: { type: 'error', message: "{{ __('dashboard::dashboard.common.error_generic') }}" },
                        }));
                    }
                },
                async restore(id) {
                    try {
                        const res = await fetch(`/dashboard/transactions/${id}/restore`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrf,
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        });
                        const json = await res.json();
                        if (!res.ok || !json.ok) throw new Error('fail');
                        this.removedIds = this.removedIds.filter(x => x !== id);
                        window.dispatchEvent(new CustomEvent('toast', {
                            detail: { type: 'success', message: json.message },
                        }));
                    } catch (e) {
                        window.dispatchEvent(new CustomEvent('toast', {
                            detail: { type: 'error', message: "{{ __('dashboard::dashboard.common.error_generic') }}" },
                        }));
                    }
                },
            };
        }
    </script>
    @endpush
@endsection
