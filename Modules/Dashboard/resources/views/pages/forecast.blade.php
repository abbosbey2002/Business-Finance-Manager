@extends('dashboard::layouts.app')

@section('title', __('dashboard::dashboard.forecast.title'))

@section('content')
    @php
        /** @var \Modules\Forecast\DTOs\Forecast $forecast */
        /** @var \Modules\Forecast\Models\ForecastThreshold $threshold */
        $startMoney = new \App\Support\Money((int) $forecast->startingBalanceMinor, (string) $forecast->currency);
        $points = $forecast->points;
        $endpoint = $points !== [] ? $points[count($points) - 1] : null;
        $endpointMoney = $endpoint
            ? new \App\Support\Money((int) $endpoint->expectedMinor, (string) $endpoint->currency)
            : null;
        $thresholdMoney = new \App\Support\Money((int) $threshold->min_balance_minor, (string) $currency);
        $minMajor = number_format($threshold->min_balance_minor / 100, 2, '.', '');
        $hasBreach = $forecast->breach !== null;
    @endphp

    <x-dashboard::page-header
        :title="__('dashboard::dashboard.forecast.title')"
        :subtitle="__('dashboard::dashboard.forecast.subtitle')">
        <x-slot:actions>
            <div class="inline-flex rounded-lg border border-gray-200 bg-white p-0.5 text-xs dark:border-gray-700 dark:bg-gray-900">
                @foreach ([30, 60, 90] as $h)
                    <a href="{{ route('dashboard.forecast', ['horizon' => $h]) }}"
                       class="rounded-md px-3 py-1.5 font-medium transition
                              {{ $horizon === $h
                                    ? 'bg-brand-500 text-white shadow-theme-xs'
                                    : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white' }}">
                        {{ $h }} {{ __('dashboard::dashboard.forecast.recurrences.days_short') }}
                    </a>
                @endforeach
            </div>
        </x-slot:actions>
    </x-dashboard::page-header>

    {{-- Hero: current vs projected end-of-horizon --}}
    <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-gray-400">
                {{ app()->getLocale() === 'ru' ? 'Сейчас' : (app()->getLocale() === 'en' ? 'Now' : 'Hozir') }}
            </p>
            <p class="mt-3 text-2xl font-semibold tabular-nums text-gray-900 dark:text-white">
                {{ $startMoney->format() }}
            </p>
        </div>

        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-gray-400">
                +{{ $forecast->horizonDays }} {{ __('dashboard::dashboard.forecast.recurrences.days_short') }}
            </p>
            <p class="mt-3 text-2xl font-semibold tabular-nums {{ $endpoint && $endpoint->expectedMinor < $threshold->min_balance_minor ? 'text-rose-600 dark:text-rose-400' : 'text-gray-900 dark:text-white' }}">
                {{ $endpointMoney?->format() ?? '—' }}
            </p>
        </div>

        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-gray-400">
                {{ __('dashboard::dashboard.forecast.chart_threshold_label') }}
            </p>
            <p class="mt-3 text-2xl font-semibold tabular-nums text-gray-900 dark:text-white">
                {{ $thresholdMoney->format() }}
            </p>
        </div>

        <div class="rounded-2xl border p-6 shadow-sm
                    {{ $hasBreach
                        ? 'border-rose-200 bg-rose-50 dark:border-rose-500/30 dark:bg-rose-500/10'
                        : 'border-emerald-200 bg-emerald-50 dark:border-emerald-500/30 dark:bg-emerald-500/10' }}">
            <p class="text-xs font-semibold uppercase tracking-[0.18em]
                      {{ $hasBreach ? 'text-rose-700 dark:text-rose-300' : 'text-emerald-700 dark:text-emerald-300' }}">
                {{ $hasBreach
                    ? (app()->getLocale() === 'ru' ? 'Внимание' : (app()->getLocale() === 'en' ? 'Heads up' : 'Diqqat'))
                    : (app()->getLocale() === 'ru' ? 'Все хорошо' : (app()->getLocale() === 'en' ? 'All clear' : 'Hammasi joyida')) }}
            </p>
            @if ($hasBreach)
                @php
                    $daysUntil = (int) \Carbon\Carbon::now()->startOfDay()->diffInDays($forecast->breach->date);
                    $breachMoney = new \App\Support\Money((int) $forecast->breach->expectedMinor, (string) $forecast->breach->currency);
                @endphp
                <p class="mt-3 text-sm font-semibold text-rose-700 dark:text-rose-200">
                    {{ __('dashboard::dashboard.forecast.breach_in_days', ['days' => $daysUntil]) }}
                </p>
                <p class="mt-1 text-xs text-rose-600/80 dark:text-rose-300/80">
                    → {{ $breachMoney->format() }}
                </p>
            @else
                <p class="mt-3 text-sm font-semibold text-emerald-700 dark:text-emerald-200">
                    {{ __('dashboard::dashboard.forecast.no_breach') }}
                </p>
            @endif
        </div>
    </section>

    {{-- Chart --}}
    <section class="mt-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
        <div class="mb-4 flex items-center justify-between">
            <div>
                <h2 class="text-base font-semibold text-gray-900 dark:text-white">
                    {{ __('dashboard::dashboard.forecast.chart_title') }}
                </h2>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    {{ $forecast->generatedAt->isoFormat('D MMM YYYY HH:mm') }}
                </p>
            </div>
            <div class="hidden gap-3 sm:flex">
                <span class="inline-flex items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400">
                    <span class="h-2 w-3 rounded-sm bg-brand-500"></span>
                    {{ __('dashboard::dashboard.forecast.chart_expected_label') }}
                </span>
                <span class="inline-flex items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400">
                    <span class="h-2 w-3 rounded-sm bg-brand-200"></span>
                    {{ __('dashboard::dashboard.forecast.chart_band_label') }}
                </span>
                <span class="inline-flex items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400">
                    <span class="h-0.5 w-3 bg-rose-400"></span>
                    {{ __('dashboard::dashboard.forecast.chart_threshold_label') }}
                </span>
            </div>
        </div>

        @php
            $points = collect($forecast->points)->map(fn ($p) => [
                'date' => $p->date->toDateString(),
                'expected' => (int) round($p->expectedMinor / 100),
                'low' => (int) round($p->lowMinor / 100),
                'high' => (int) round($p->highMinor / 100),
            ])->values();
        @endphp

        <div id="chart-forecast"
             x-data="forecastChart(@js($points), {{ (int) round($threshold->min_balance_minor / 100) }})"
             x-init="render()"
             class="h-80"></div>

        @if ($summary)
            <p class="mt-4 whitespace-pre-line rounded-xl bg-gray-50 px-4 py-3 text-xs text-gray-600 dark:bg-gray-800/50 dark:text-gray-300">{{ $summary }}</p>
        @endif
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        {{-- Threshold form --}}
        <section class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <h2 class="text-base font-semibold text-gray-900 dark:text-white">
                {{ __('dashboard::dashboard.forecast.threshold.title') }}
            </h2>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                {{ __('dashboard::dashboard.forecast.threshold.subtitle') }}
            </p>

            <form method="POST" action="{{ route('dashboard.forecast.update') }}" class="mt-5 space-y-4">
                @csrf

                <div>
                    <label for="min-balance" class="block text-xs font-medium text-gray-500 dark:text-gray-400">
                        {{ __('dashboard::dashboard.forecast.threshold.min_balance') }}
                    </label>
                    <div class="relative mt-1.5">
                        <input id="min-balance" type="number" step="0.01" min="0" required
                               name="min_balance_major"
                               value="{{ old('min_balance_major', $minMajor) }}"
                               class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 pr-14 text-sm font-medium tabular-nums text-gray-900 shadow-theme-xs transition focus:border-brand-500 focus:outline-none focus:ring-4 focus:ring-brand-500/12 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        <span class="absolute inset-y-0 right-3 flex items-center text-xs font-medium uppercase tracking-wide text-gray-400">
                            {{ $currency }}
                        </span>
                    </div>
                    @error('min_balance_major')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="horizon-days" class="block text-xs font-medium text-gray-500 dark:text-gray-400">
                            {{ __('dashboard::dashboard.forecast.threshold.horizon_days') }}
                        </label>
                        <input id="horizon-days" type="number" min="7" max="90" required
                               name="horizon_days"
                               value="{{ old('horizon_days', $threshold->horizon_days) }}"
                               class="mt-1.5 w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm tabular-nums text-gray-900 shadow-theme-xs transition focus:border-brand-500 focus:outline-none focus:ring-4 focus:ring-brand-500/12 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label for="notify-within" class="block text-xs font-medium text-gray-500 dark:text-gray-400">
                            {{ __('dashboard::dashboard.forecast.threshold.notify_within_days') }}
                        </label>
                        <input id="notify-within" type="number" min="1" max="60" required
                               name="notify_within_days"
                               value="{{ old('notify_within_days', $threshold->notify_within_days) }}"
                               class="mt-1.5 w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm tabular-nums text-gray-900 shadow-theme-xs transition focus:border-brand-500 focus:outline-none focus:ring-4 focus:ring-brand-500/12 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>
                </div>

                <label class="flex items-center gap-3 rounded-lg bg-gray-50 px-4 py-3 dark:bg-gray-800/40">
                    <input type="checkbox" name="is_active" value="1"
                           @checked(old('is_active', $threshold->is_active))
                           class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500/30">
                    <span class="text-sm font-medium text-gray-900 dark:text-white">
                        {{ __('dashboard::dashboard.forecast.threshold.is_active') }}
                    </span>
                </label>

                <button type="submit"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-500/25">
                    {{ __('dashboard::dashboard.forecast.threshold.save') }}
                </button>
            </form>
        </section>

        {{-- Recurrences --}}
        <section class="rounded-2xl border border-gray-100 bg-white shadow-sm lg:col-span-2 dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                <h2 class="text-base font-semibold text-gray-900 dark:text-white">
                    {{ __('dashboard::dashboard.forecast.recurrences_title') }}
                </h2>
                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    {{ count($forecast->recurrences) }}
                </span>
            </div>

            @if (count($forecast->recurrences) === 0)
                <x-dashboard::empty-state
                    :title="__('dashboard::dashboard.forecast.recurrences_empty')"
                    icon="◌" />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-800">
                        <thead class="bg-gray-50/60 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:bg-gray-800/40 dark:text-gray-400">
                            <tr>
                                <th class="px-6 py-3">{{ __('dashboard::dashboard.forecast.recurrences.category') }}</th>
                                <th class="px-6 py-3">{{ __('dashboard::dashboard.forecast.recurrences.type') }}</th>
                                <th class="px-6 py-3 text-right">{{ __('dashboard::dashboard.forecast.recurrences.amount') }}</th>
                                <th class="px-6 py-3">{{ __('dashboard::dashboard.forecast.recurrences.period') }}</th>
                                <th class="px-6 py-3">{{ __('dashboard::dashboard.forecast.recurrences.next_due') }}</th>
                                <th class="px-6 py-3">{{ __('dashboard::dashboard.forecast.recurrences.confidence') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm dark:divide-gray-800">
                            @foreach ($forecast->recurrences as $rec)
                                @php
                                    $isExpense = $rec->type === 'expense';
                                    $recMoney = new \App\Support\Money((int) $rec->amountMinor, (string) $rec->currency);
                                    $confPct = (int) round($rec->confidence * 100);
                                @endphp
                                <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-800/40">
                                    <td class="px-6 py-3 font-medium text-gray-900 dark:text-white">{{ $rec->categoryName }}</td>
                                    <td class="px-6 py-3">
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium
                                                     {{ $isExpense ? 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' }}">
                                            {{ __('dashboard::dashboard.transactions.filters.'.$rec->type) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-3 text-right font-medium tabular-nums {{ $isExpense ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                        {{ $isExpense ? '−' : '+' }} {{ $recMoney->format() }}
                                    </td>
                                    <td class="px-6 py-3 text-gray-600 dark:text-gray-400">
                                        ~{{ $rec->periodDays }} {{ __('dashboard::dashboard.forecast.recurrences.days_short') }}
                                    </td>
                                    <td class="px-6 py-3 text-gray-600 dark:text-gray-400">
                                        {{ $rec->nextDueOn->isoFormat('D MMM') }}
                                    </td>
                                    <td class="px-6 py-3">
                                        <div class="flex items-center gap-2">
                                            <div class="h-1.5 w-16 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                                                <div class="h-full rounded-full bg-brand-500" style="width: {{ $confPct }}%"></div>
                                            </div>
                                            <span class="text-xs tabular-nums text-gray-500 dark:text-gray-400">{{ $confPct }}%</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    {{-- Recent alerts --}}
    <section class="mt-6 rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
        <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4 dark:border-gray-800">
            <h2 class="text-base font-semibold text-gray-900 dark:text-white">
                {{ __('dashboard::dashboard.forecast.alerts_title') }}
            </h2>
        </div>

        @if ($alerts->isEmpty())
            <x-dashboard::empty-state
                :title="__('dashboard::dashboard.forecast.alerts_empty')"
                icon="◔" />
        @else
            <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                @foreach ($alerts as $alert)
                    @php
                        $alertMoney = new \App\Support\Money((int) $alert->projected_balance_minor, (string) $alert->currency);
                        $thrMoney = new \App\Support\Money((int) $alert->threshold_minor, (string) $alert->currency);
                    @endphp
                    <li class="flex items-start justify-between gap-4 px-6 py-4">
                        <div class="flex items-start gap-3">
                            <span class="mt-0.5 inline-flex h-8 w-8 items-center justify-center rounded-full bg-rose-50 text-rose-500 dark:bg-rose-500/15 dark:text-rose-300">
                                <x-dashboard::icon name="alert" class="h-4 w-4" />
                            </span>
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">
                                    {{ $alert->breach_date->isoFormat('D MMM YYYY') }}
                                    <span class="text-gray-400">·</span>
                                    {{ $alertMoney->format() }}
                                </p>
                                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                    {{ __('dashboard::dashboard.forecast.chart_threshold_label') }}: {{ $thrMoney->format() }}
                                </p>
                            </div>
                        </div>
                        <span class="shrink-0 text-xs text-gray-400">
                            {{ $alert->created_at?->diffForHumans() }}
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    @push('scripts')
    <script>
        (function () {
            if (typeof window.ApexCharts === 'undefined') {
                const s = document.createElement('script');
                s.src = 'https://cdn.jsdelivr.net/npm/apexcharts';
                document.head.appendChild(s);
            }
        })();

        function forecastChart(points, thresholdMajor) {
            return {
                chart: null,
                render() {
                    const ensure = () => {
                        if (typeof window.ApexCharts === 'undefined') return setTimeout(ensure, 100);
                        const expected = points.map(p => ({ x: p.date, y: p.expected }));
                        const band = points.map(p => ({ x: p.date, y: [p.low, p.high] }));
                        const threshold = points.map(p => ({ x: p.date, y: thresholdMajor }));

                        const fmt = (v) => new Intl.NumberFormat('ru-RU').format(Math.round(v)) + ' {{ $currency }}';

                        this.chart = new ApexCharts(document.querySelector('#chart-forecast'), {
                            chart: {
                                type: 'line',
                                height: 320,
                                toolbar: { show: false },
                                fontFamily: 'Outfit, system-ui, sans-serif',
                                animations: { speed: 250 },
                            },
                            series: [
                                { name: '{{ __('dashboard::dashboard.forecast.chart_band_label') }}', type: 'rangeArea', data: band },
                                { name: '{{ __('dashboard::dashboard.forecast.chart_expected_label') }}', type: 'line', data: expected },
                                { name: '{{ __('dashboard::dashboard.forecast.chart_threshold_label') }}', type: 'line', data: threshold },
                            ],
                            colors: ['#a5b4fc', '#465fff', '#f43f5e'],
                            stroke: { curve: 'smooth', width: [0, 3, 1.5], dashArray: [0, 0, 6] },
                            fill: { opacity: [0.25, 1, 1] },
                            dataLabels: { enabled: false },
                            xaxis: { type: 'datetime', labels: { style: { colors: '#9ca3af', fontSize: '11px' } } },
                            yaxis: { labels: { style: { colors: '#9ca3af', fontSize: '11px' }, formatter: fmt } },
                            tooltip: {
                                shared: true,
                                x: { format: 'd MMM yyyy' },
                                y: { formatter: fmt },
                            },
                            grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
                            legend: { show: false },
                            markers: { size: 0 },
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
