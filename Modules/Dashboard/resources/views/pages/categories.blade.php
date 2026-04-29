@extends('dashboard::layouts.app')

@section('title', __('dashboard::dashboard.categories.title'))

@section('content')
    <x-dashboard::page-header
        :title="__('dashboard::dashboard.categories.title')"
        :subtitle="__('dashboard::dashboard.categories.subtitle')" />

    @php
        $buckets = [
            [
                'title' => __('dashboard::dashboard.categories.expense'),
                'tone' => 'rose',
                'system' => $expense_system,
                'custom' => $expense_custom,
            ],
            [
                'title' => __('dashboard::dashboard.categories.income'),
                'tone' => 'emerald',
                'system' => $income_system,
                'custom' => $income_custom,
            ],
        ];
    @endphp

    <div class="grid gap-6 lg:grid-cols-2">
        @foreach ($buckets as $bucket)
            <section class="rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                    <div>
                        <h2 class="flex items-center gap-2 text-base font-semibold text-gray-900 dark:text-white">
                            <span class="h-2 w-2 rounded-full {{ $bucket['tone'] === 'rose' ? 'bg-rose-500' : 'bg-emerald-500' }}"></span>
                            {{ $bucket['title'] }}
                        </h2>
                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                            {{ $bucket['system']->count() + $bucket['custom']->count() }}
                        </p>
                    </div>
                </div>

                <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($bucket['system'] as $cat)
                        <li class="flex items-center gap-3 px-6 py-3 transition hover:bg-gray-50/60 dark:hover:bg-gray-800/40">
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-xs font-semibold text-white"
                                  style="background-color: {{ $cat->color ?? '#465fff' }};">
                                {{ mb_strtoupper(mb_substr($cat->localizedName(app()->getLocale()), 0, 1)) }}
                            </span>
                            <span class="flex-1 text-sm font-medium text-gray-900 dark:text-white">
                                {{ $cat->localizedName(app()->getLocale()) }}
                            </span>
                            <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-medium uppercase tracking-wider text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                                {{ __('dashboard::dashboard.categories.system') }}
                            </span>
                        </li>
                    @endforeach

                    @foreach ($bucket['custom'] as $cat)
                        <li class="flex items-center gap-3 px-6 py-3 transition hover:bg-gray-50/60 dark:hover:bg-gray-800/40">
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-xs font-semibold text-white"
                                  style="background-color: {{ $cat->color ?? '#465fff' }};">
                                {{ mb_strtoupper(mb_substr($cat->localizedName(app()->getLocale()), 0, 1)) }}
                            </span>
                            <span class="flex-1 text-sm font-medium text-gray-900 dark:text-white">
                                {{ $cat->localizedName(app()->getLocale()) }}
                            </span>
                            <span class="rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-medium uppercase tracking-wider text-brand-700 dark:bg-brand-500/10 dark:text-brand-300">
                                {{ __('dashboard::dashboard.categories.custom') }}
                            </span>
                        </li>
                    @endforeach

                    @if ($bucket['system']->isEmpty() && $bucket['custom']->isEmpty())
                        <li class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">—</li>
                    @endif
                </ul>
            </section>
        @endforeach
    </div>
@endsection
