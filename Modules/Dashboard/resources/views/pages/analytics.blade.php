@extends('dashboard::layouts.app')

@section('title', __('dashboard::dashboard.analytics.title'))

@section('content')
    <x-dashboard::page-header
        :title="__('dashboard::dashboard.analytics.title')"
        :subtitle="__('dashboard::dashboard.analytics.subtitle')" />

    <section class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
        <h2 class="mb-4 text-base font-semibold text-gray-900">
            {{ __('dashboard::dashboard.analytics.cashflow') }}
        </h2>

        @if (empty($series['income']) && empty($series['expense']))
            <x-dashboard::empty-state :title="__('dashboard::dashboard.analytics.empty')" icon="◔" />
        @else
            <div id="chart-cashflow"
                 x-data="cashflowChart(@js($series))"
                 x-init="render()"
                 class="h-80"></div>
        @endif
    </section>

    <section class="mt-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
        <h2 class="mb-4 text-base font-semibold text-gray-900">
            {{ __('dashboard::dashboard.analytics.breakdown') }}
        </h2>

        @if ($breakdown->isEmpty())
            <x-dashboard::empty-state :title="__('dashboard::dashboard.analytics.empty')" icon="◔" />
        @else
            <div class="grid gap-6 lg:grid-cols-2">
                <div id="chart-breakdown"
                     x-data="breakdownChart(@js($breakdown->values()))"
                     x-init="render()"
                     class="h-80"></div>

                <ul class="space-y-2">
                    @foreach ($breakdown as $row)
                        @php $money = new \App\Support\Money((int) $row->total_minor, (string) $currency); @endphp
                        <li class="flex items-center justify-between rounded-lg border border-gray-100 px-4 py-2.5 text-sm">
                            <span class="flex items-center gap-2">
                                <span class="inline-block h-2.5 w-2.5 rounded-full"
                                      style="background: {{ $row->color ?? '#465fff' }}"></span>
                                <span class="font-medium text-gray-900">{{ $row->category_name }}</span>
                                <span class="text-gray-400">·</span>
                                <span class="text-xs text-gray-500">{{ $row->transaction_count }}</span>
                            </span>
                            <span class="font-semibold text-gray-900">{{ $money->format() }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </section>

    @push('scripts')
    <script>
        (function () {
            // ApexCharts is shipped via npm in the project; if not yet imported in app.js,
            // we load it lazily on the analytics page only.
            if (typeof window.ApexCharts === 'undefined') {
                const s = document.createElement('script');
                s.src = 'https://cdn.jsdelivr.net/npm/apexcharts';
                document.head.appendChild(s);
            }
        })();

        function fmtUZS(v) {
            return new Intl.NumberFormat('ru-RU').format(Math.round(v / 100)) + ' UZS';
        }

        function cashflowChart(series) {
            return {
                chart: null,
                render() {
                    const ensure = () => {
                        if (typeof window.ApexCharts === 'undefined') return setTimeout(ensure, 100);
                        const incomeSeries = series.income.map(p => ({ x: p.date, y: p.total_minor }));
                        const expenseSeries = series.expense.map(p => ({ x: p.date, y: p.total_minor }));
                        this.chart = new ApexCharts(document.querySelector('#chart-cashflow'), {
                            chart: { type: 'area', height: 320, toolbar: { show: false }, fontFamily: 'Outfit' },
                            series: [
                                { name: '{{ __('dashboard::dashboard.transactions.filters.income') }}', data: incomeSeries },
                                { name: '{{ __('dashboard::dashboard.transactions.filters.expense') }}', data: expenseSeries },
                            ],
                            colors: ['#10b981', '#f43f5e'],
                            stroke: { curve: 'smooth', width: 2 },
                            fill: { type: 'gradient', gradient: { opacityFrom: 0.4, opacityTo: 0 } },
                            dataLabels: { enabled: false },
                            xaxis: { type: 'datetime' },
                            yaxis: { labels: { formatter: fmtUZS } },
                            tooltip: { y: { formatter: fmtUZS } },
                            grid: { borderColor: '#f3f4f6' },
                        });
                        this.chart.render();
                    };
                    ensure();
                },
            };
        }

        function breakdownChart(rows) {
            return {
                chart: null,
                render() {
                    const ensure = () => {
                        if (typeof window.ApexCharts === 'undefined') return setTimeout(ensure, 100);
                        const labels = rows.map(r => r.category_name);
                        const data = rows.map(r => r.total_minor);
                        const colors = rows.map(r => r.color || '#465fff');
                        this.chart = new ApexCharts(document.querySelector('#chart-breakdown'), {
                            chart: { type: 'donut', height: 320, fontFamily: 'Outfit' },
                            series: data,
                            labels,
                            colors,
                            legend: { show: false },
                            dataLabels: { enabled: false },
                            tooltip: { y: { formatter: fmtUZS } },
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
