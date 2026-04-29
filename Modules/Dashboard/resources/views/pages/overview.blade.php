@extends('dashboard::layouts.app')

@section('title', __('dashboard::dashboard.overview.title'))

@section('content')
    @php
        /** @var \App\Support\Money $netMoney */
        $netMoney = new \App\Support\Money((int) $net_current, (string) $currency);
        $netDelta = (int) $net_current - (int) $net_previous;
        $netPct = $net_previous != 0
            ? round((($net_current - $net_previous) / abs($net_previous)) * 100, 1)
            : null;
        $netUp = $netDelta > 0;
        $netDown = $netDelta < 0;
        $hasAnyTx = $recent->total() > 0;
    @endphp

    <x-dashboard::page-header
        :title="__('dashboard::dashboard.overview.title')"
        :subtitle="__('dashboard::dashboard.overview.subtitle')">
        <x-slot:actions>
            <span class="hidden text-xs text-gray-400 sm:inline-flex items-center gap-1.5">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                {{ \Carbon\Carbon::now()->isoFormat('D MMMM YYYY') }}
            </span>
        </x-slot:actions>
    </x-dashboard::page-header>

    {{-- Hero: net cash flow + 30-day sparkline --}}
    <section class="relative overflow-hidden rounded-2xl border border-gray-100 bg-gradient-to-br from-white to-gray-50/60 p-6 shadow-sm dark:border-gray-800 dark:from-gray-900 dark:to-gray-950 sm:p-8">
        <div class="grid gap-6 lg:grid-cols-5 lg:items-center">
            <div class="lg:col-span-2">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-gray-400">
                    {{ __('dashboard::dashboard.overview.kpi.net') }} · {{ \Carbon\Carbon::now()->isoFormat('MMMM') }}
                </p>
                <p class="mt-2 flex items-baseline gap-2 font-semibold leading-none">
                    <span class="text-4xl text-gray-900 sm:text-5xl dark:text-white">
                        {{ $netMoney->format() }}
                    </span>
                </p>
                <p class="mt-3 inline-flex items-center gap-2 rounded-full px-2.5 py-1 text-xs font-medium
                          {{ $netUp ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' :
                             ($netDown ? 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300' :
                             'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300') }}">
                    <span>{{ $netUp ? '▲' : ($netDown ? '▼' : '·') }}</span>
                    @if ($netPct !== null)
                        <span>{{ number_format(abs($netPct), 1) }}%</span>
                    @else
                        <span>{{ (new \App\Support\Money(abs($netDelta), $currency))->format() }}</span>
                    @endif
                    <span class="text-gray-500 dark:text-gray-400">
                        {{ __('dashboard::dashboard.overview.kpi.vs_last_month') }}
                    </span>
                </p>
            </div>

            <div class="lg:col-span-3">
                <div id="overview-spark"
                     x-data="overviewSpark(@js($sparkline))"
                     x-init="render()"
                     class="h-32 sm:h-36"
                     role="img"
                     aria-label="30 day cash flow sparkline"></div>
                <div class="mt-2 flex justify-between text-[10px] font-medium uppercase tracking-wider text-gray-400">
                    <span>{{ \Carbon\Carbon::now()->subDays(29)->isoFormat('D MMM') }}</span>
                    <span>{{ __('dashboard::dashboard.common.today') }}</span>
                </div>
            </div>
        </div>
    </section>

    {{-- KPI strip --}}
    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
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

        {{-- Forecast widget tile --}}
        <a href="{{ route('dashboard.forecast') }}"
           class="group relative block overflow-hidden rounded-2xl border border-gray-100 bg-gradient-to-br from-brand-500 to-brand-700 p-6 text-white shadow-theme-sm transition hover:shadow-theme-md focus:outline-none focus:ring-4 focus:ring-brand-500/30">
            <div class="absolute -right-6 -top-6 h-28 w-28 rounded-full bg-white/10 blur-2xl"></div>
            <p class="relative text-xs font-semibold uppercase tracking-[0.18em] text-white/70">
                {{ __('dashboard::dashboard.overview.forecast_title') }}
            </p>
            @if ($forecast_error)
                <p class="relative mt-3 text-sm text-white/90">
                    {{ __('dashboard::dashboard.overview.forecast_error') }}
                </p>
            @elseif ($forecast === null)
                <p class="relative mt-3 text-sm text-white/90">
                    {{ __('dashboard::dashboard.overview.forecast_loading') }}
                </p>
            @else
                @php
                    $points = $forecast->points;
                    $endpoint = $points !== [] ? $points[count($points) - 1] : null;
                    $endpointFmt = $endpoint
                        ? (new \App\Support\Money((int) $endpoint->expectedMinor, (string) $endpoint->currency))->format()
                        : '—';
                @endphp
                <p class="relative mt-3 text-2xl font-semibold leading-tight">{{ $endpointFmt }}</p>
                <p class="relative mt-1 text-xs text-white/80">
                    @if ($forecast->breach !== null)
                        @php
                            $daysUntil = (int) \Carbon\Carbon::now()->startOfDay()->diffInDays($forecast->breach->date);
                        @endphp
                        <span class="inline-flex items-center gap-1">
                            <x-dashboard::icon name="alert" class="h-3.5 w-3.5" />
                            {{ __('dashboard::dashboard.forecast.breach_in_days', ['days' => $daysUntil]) }}
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1">
                            <x-dashboard::icon name="check" class="h-3.5 w-3.5" />
                            {{ __('dashboard::dashboard.overview.forecast_no_breach') }}
                        </span>
                    @endif
                </p>
                <p class="relative mt-3 text-[11px] uppercase tracking-wider text-white/60">
                    {{ __('dashboard::dashboard.overview.forecast_recurrences_label') }}
                    · {{ count($forecast->recurrences) }}
                </p>
            @endif

            <span class="relative mt-4 inline-flex items-center gap-1 text-xs font-medium text-white/90 transition group-hover:gap-2">
                {{ __('dashboard::dashboard.overview.forecast_open') }} →
            </span>
        </a>
    </div>

    {{-- Body grid --}}
    <div class="mt-8 grid gap-6 lg:grid-cols-3">
        {{-- Recent transactions --}}
        <section class="rounded-2xl border border-gray-100 bg-white shadow-sm lg:col-span-2 dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                <div>
                    <h2 class="text-base font-semibold text-gray-900 dark:text-white">
                        {{ __('dashboard::dashboard.overview.recent_title') }}
                    </h2>
                    @if ($hasAnyTx)
                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                            {{ $recent->total() }} · {{ \Carbon\Carbon::now()->isoFormat('MMMM') }}
                        </p>
                    @endif
                </div>
                @if ($hasAnyTx)
                    <a href="{{ route('dashboard.transactions.index') }}"
                       class="inline-flex items-center gap-1 text-xs font-medium text-brand-500 transition hover:text-brand-600">
                        {{ __('dashboard::dashboard.overview.recent_view_all') }} →
                    </a>
                @endif
            </div>

            @if (! $hasAnyTx)
                <x-dashboard::empty-state
                    :title="__('dashboard::dashboard.overview.recent_empty')"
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
                <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($recent as $tx)
                        @php
                            $isExpense = $tx->type === 'expense';
                            $money = new \App\Support\Money((int) $tx->amount_minor, (string) $tx->currency);
                            $catName = $tx->category ? $tx->category->localizedName(app()->getLocale()) : '—';
                            $catColor = $tx->category?->color ?? '#9ca3af';
                            $occurred = \Carbon\Carbon::parse($tx->occurred_on);
                        @endphp
                        <li class="group flex items-center justify-between px-6 py-3 transition hover:bg-gray-50/60 dark:hover:bg-gray-800/40">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-semibold ring-1 ring-inset"
                                      style="background: {{ $catColor }}1f; color: {{ $catColor }}; --tw-ring-color: {{ $catColor }}33;">
                                    {{ mb_strtoupper(mb_substr($catName, 0, 1)) }}
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-gray-900 dark:text-white">
                                        {{ $catName }}
                                    </p>
                                    <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                                        {{ $occurred->isoFormat('D MMM') }}
                                        @if ($tx->note)
                                            <span class="text-gray-300 dark:text-gray-600">·</span>
                                            <span class="text-gray-500 dark:text-gray-400">{{ $tx->note }}</span>
                                        @endif
                                        @if ($tx->source !== 'dashboard')
                                            <span class="ml-1 rounded-md bg-gray-100 px-1.5 py-0.5 text-[10px] font-medium uppercase tracking-wider text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                                                {{ $tx->source }}
                                            </span>
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <p class="ml-3 shrink-0 text-sm font-semibold tabular-nums {{ $isExpense ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                {{ $isExpense ? '−' : '+' }} {{ $money->format() }}
                            </p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Top categories --}}
        <section class="rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                <h2 class="text-base font-semibold text-gray-900 dark:text-white">
                    {{ __('dashboard::dashboard.overview.breakdown_title') }}
                </h2>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    {{ \Carbon\Carbon::now()->isoFormat('MMMM YYYY') }}
                </p>
            </div>

            @if ($breakdown->isEmpty())
                <x-dashboard::empty-state
                    :title="__('dashboard::dashboard.overview.breakdown_empty')"
                    icon="◔" />
            @else
                <ul class="space-y-4 px-6 py-5">
                    @php $maxTotal = (int) max($breakdown->pluck('total_minor')->all() ?: [1]); @endphp
                    @foreach ($breakdown as $row)
                        @php
                            $money = new \App\Support\Money((int) $row->total_minor, (string) $currency);
                            $pct = $maxTotal > 0 ? min(100, ($row->total_minor / $maxTotal) * 100) : 0;
                            $color = $row->color ?? '#465fff';
                        @endphp
                        <li>
                            <div class="flex items-center justify-between text-sm">
                                <span class="flex min-w-0 items-center gap-2">
                                    <span class="h-2 w-2 shrink-0 rounded-full" style="background-color: {{ $color }};"></span>
                                    <span class="truncate font-medium text-gray-900 dark:text-white">{{ $row->category_name }}</span>
                                </span>
                                <span class="ml-2 shrink-0 tabular-nums text-gray-500 dark:text-gray-400">{{ $money->format() }}</span>
                            </div>
                            <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                                <div class="h-full rounded-full transition-all duration-500"
                                     style="width: {{ $pct }}%; background-color: {{ $color }};"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    @push('scripts')
    <script>
        (function () {
            if (typeof window.ApexCharts === 'undefined') {
                const s = document.createElement('script');
                s.src = 'https://cdn.jsdelivr.net/npm/apexcharts';
                document.head.appendChild(s);
            }
        })();

        function overviewSpark(points) {
            return {
                chart: null,
                render() {
                    const ensure = () => {
                        if (typeof window.ApexCharts === 'undefined') return setTimeout(ensure, 100);
                        const data = points.map(p => ({ x: p.date, y: Math.round(p.net_minor / 100) }));
                        const allZero = data.every(d => d.y === 0);
                        this.chart = new ApexCharts(document.querySelector('#overview-spark'), {
                            chart: {
                                type: 'area',
                                height: 140,
                                sparkline: { enabled: true },
                                fontFamily: 'Outfit, system-ui, sans-serif',
                                animations: { speed: 250 },
                            },
                            series: [{ name: 'Net', data: allZero ? data.map(d => ({...d, y: 0})) : data }],
                            stroke: { curve: 'smooth', width: 2.5 },
                            colors: ['#465fff'],
                            fill: {
                                type: 'gradient',
                                gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0, stops: [0, 100] },
                            },
                            tooltip: {
                                fixed: { enabled: false },
                                x: { format: 'd MMM' },
                                y: {
                                    formatter: (v) => new Intl.NumberFormat('ru-RU').format(v) + ' {{ $currency }}',
                                    title: { formatter: () => '' },
                                },
                                marker: { show: false },
                            },
                            xaxis: { type: 'datetime', crosshairs: { show: false } },
                        });
                        this.chart.render();
                    };
                    ensure();
                },
            };
        }
    </script>
    @endpush
@endsection
