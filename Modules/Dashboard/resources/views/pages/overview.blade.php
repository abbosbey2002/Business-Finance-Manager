@extends('dashboard::layouts.app')

@section('title', __('dashboard::dashboard.overview.title'))

@section('content')
    <x-dashboard::page-header
        :title="__('dashboard::dashboard.overview.title')"
        :subtitle="__('dashboard::dashboard.overview.subtitle')" />

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <x-dashboard::kpi
            :label="__('dashboard::dashboard.overview.kpi.income')"
            :amountMinor="$income['current']->minor"
            :currency="$currency"
            :deltaMinor="$income['delta_minor']"
            :deltaPct="$income['delta_pct']"
            tone="income" />

        <x-dashboard::kpi
            :label="__('dashboard::dashboard.overview.kpi.expense')"
            :amountMinor="$expense['current']->minor"
            :currency="$currency"
            :deltaMinor="$expense['delta_minor']"
            :deltaPct="$expense['delta_pct']"
            tone="expense" />

        <x-dashboard::kpi
            :label="__('dashboard::dashboard.overview.kpi.net')"
            :amountMinor="$net_current"
            :currency="$currency"
            :deltaMinor="$net_current - $net_previous"
            :deltaPct="$net_previous !== 0 ? round((($net_current - $net_previous) / abs($net_previous)) * 100, 2) : null" />
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-3">
        {{-- Recent transactions --}}
        <section class="rounded-2xl border border-gray-100 bg-white shadow-sm lg:col-span-2">
            <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                <h2 class="text-base font-semibold text-gray-900">
                    {{ __('dashboard::dashboard.overview.recent_title') }}
                </h2>
                <a href="{{ route('dashboard.transactions.index') }}"
                   class="text-sm font-medium text-brand-500 hover:text-brand-600">→</a>
            </div>

            @if ($recent->isEmpty())
                <x-dashboard::empty-state
                    :title="__('dashboard::dashboard.overview.recent_empty')"
                    icon="∅" />
            @else
                <ul class="divide-y divide-gray-100">
                    @foreach ($recent as $tx)
                        @php
                            $isExpense = $tx->type === 'expense';
                            $money = new \App\Support\Money((int) $tx->amount_minor, (string) $tx->currency);
                        @endphp
                        <li class="flex items-center justify-between px-6 py-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="inline-flex h-8 w-8 items-center justify-center rounded-full text-xs font-semibold"
                                      style="background: {{ $tx->category?->color ?? '#e5e7eb' }}1a; color: {{ $tx->category?->color ?? '#6b7280' }};">
                                    {{ mb_strtoupper(mb_substr($tx->category?->name ?? '?', 0, 1)) }}
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-gray-900">
                                        {{ $tx->category?->name ?? '—' }}
                                    </p>
                                    <p class="truncate text-xs text-gray-500">
                                        {{ \Carbon\Carbon::parse($tx->occurred_on)->isoFormat('D MMM') }}
                                        @if ($tx->note)
                                            · {{ $tx->note }}
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <p class="text-sm font-semibold {{ $isExpense ? 'text-rose-600' : 'text-emerald-600' }}">
                                {{ $isExpense ? '−' : '+' }} {{ $money->format() }}
                            </p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Top expense breakdown --}}
        <section class="rounded-2xl border border-gray-100 bg-white shadow-sm">
            <div class="border-b border-gray-100 px-6 py-4">
                <h2 class="text-base font-semibold text-gray-900">
                    {{ __('dashboard::dashboard.overview.breakdown_title') }}
                </h2>
            </div>

            @if ($breakdown->isEmpty())
                <x-dashboard::empty-state
                    :title="__('dashboard::dashboard.overview.breakdown_empty')"
                    icon="◔" />
            @else
                <ul class="space-y-3 px-6 py-4">
                    @php $maxTotal = (int) max($breakdown->pluck('total_minor')->all() ?: [1]); @endphp
                    @foreach ($breakdown as $row)
                        @php
                            $money = new \App\Support\Money((int) $row->total_minor, (string) $currency);
                            $pct = $maxTotal > 0 ? min(100, ($row->total_minor / $maxTotal) * 100) : 0;
                        @endphp
                        <li>
                            <div class="flex items-center justify-between text-sm">
                                <span class="truncate font-medium text-gray-900">{{ $row->category_name }}</span>
                                <span class="text-gray-500">{{ $money->format() }}</span>
                            </div>
                            <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-gray-100">
                                <div class="h-full rounded-full"
                                     style="width: {{ $pct }}%; background-color: {{ $row->color ?? '#465fff' }};"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
