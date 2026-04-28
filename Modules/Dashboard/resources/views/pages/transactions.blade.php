@extends('dashboard::layouts.app')

@section('title', __('dashboard::dashboard.transactions.title'))

@section('content')
    <x-dashboard::page-header
        :title="__('dashboard::dashboard.transactions.title')"
        :subtitle="__('dashboard::dashboard.transactions.subtitle')" />

    <form method="GET" action="{{ route('dashboard.transactions.index') }}"
          class="mb-6 grid gap-3 rounded-2xl border border-gray-100 bg-white p-4 shadow-sm md:grid-cols-4">
        <input type="text" name="search" value="{{ $filters['search'] ?? '' }}"
               placeholder="{{ __('dashboard::dashboard.transactions.table.note') }}"
               class="rounded-lg border border-gray-200 px-3 py-2 text-sm">

        <select name="type" class="rounded-lg border border-gray-200 px-3 py-2 text-sm">
            <option value="">{{ __('dashboard::dashboard.transactions.filters.all_types') }}</option>
            <option value="income" @selected(($filters['type'] ?? null) === 'income')>
                {{ __('dashboard::dashboard.transactions.filters.income') }}
            </option>
            <option value="expense" @selected(($filters['type'] ?? null) === 'expense')>
                {{ __('dashboard::dashboard.transactions.filters.expense') }}
            </option>
        </select>

        <select name="category_id" class="rounded-lg border border-gray-200 px-3 py-2 text-sm">
            <option value="">{{ __('dashboard::dashboard.transactions.filters.all_categories') }}</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->id }}" @selected((int) ($filters['category_id'] ?? 0) === $cat->id)>
                    {{ $cat->localizedName(app()->getLocale()) }}
                </option>
            @endforeach
        </select>

        <select name="range" class="rounded-lg border border-gray-200 px-3 py-2 text-sm"
                onchange="this.form.submit()">
            <option value="">{{ __('dashboard::dashboard.transactions.filters.all') }}</option>
            <option value="this_month" @selected(($filters['range'] ?? null) === 'this_month')>
                {{ __('dashboard::dashboard.transactions.filters.this_month') }}
            </option>
            <option value="last_month" @selected(($filters['range'] ?? null) === 'last_month')>
                {{ __('dashboard::dashboard.transactions.filters.last_month') }}
            </option>
            <option value="this_year" @selected(($filters['range'] ?? null) === 'this_year')>
                {{ __('dashboard::dashboard.transactions.filters.this_year') }}
            </option>
        </select>
    </form>

    <section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
        @if ($transactions->isEmpty())
            <x-dashboard::empty-state
                :title="__('dashboard::dashboard.transactions.empty.title')"
                :description="__('dashboard::dashboard.transactions.empty.description')"
                icon="◌" />
        @else
            <table class="min-w-full divide-y divide-gray-100">
                <thead class="bg-gray-50 text-left text-xs font-medium uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-6 py-3">{{ __('dashboard::dashboard.transactions.table.date') }}</th>
                        <th class="px-6 py-3">{{ __('dashboard::dashboard.transactions.table.category') }}</th>
                        <th class="px-6 py-3">{{ __('dashboard::dashboard.transactions.table.note') }}</th>
                        <th class="px-6 py-3">{{ __('dashboard::dashboard.transactions.table.source') }}</th>
                        <th class="px-6 py-3 text-right">{{ __('dashboard::dashboard.transactions.table.amount') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    @foreach ($transactions as $tx)
                        @php
                            $money = new \App\Support\Money((int) $tx->amount_minor, (string) $tx->currency);
                            $isExpense = $tx->type === 'expense';
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-3 text-gray-700 whitespace-nowrap">
                                {{ \Carbon\Carbon::parse($tx->occurred_on)->isoFormat('YYYY-MM-DD') }}
                            </td>
                            <td class="px-6 py-3">
                                <span class="inline-flex items-center gap-2">
                                    <span class="h-2 w-2 rounded-full"
                                          style="background-color: {{ $tx->category?->color ?? '#9ca3af' }};"></span>
                                    {{ $tx->category?->name ?? '—' }}
                                </span>
                            </td>
                            <td class="px-6 py-3 text-gray-600">{{ $tx->note ?? '—' }}</td>
                            <td class="px-6 py-3 text-gray-500 text-xs uppercase">{{ $tx->source }}</td>
                            <td class="px-6 py-3 text-right font-medium {{ $isExpense ? 'text-rose-600' : 'text-emerald-600' }}">
                                {{ $isExpense ? '−' : '+' }} {{ $money->format() }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="border-t border-gray-100 px-6 py-3">
                {{ $transactions->withQueryString()->links() }}
            </div>
        @endif
    </section>
@endsection
