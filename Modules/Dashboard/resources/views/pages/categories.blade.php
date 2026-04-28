@extends('dashboard::layouts.app')

@section('title', __('dashboard::dashboard.categories.title'))

@section('content')
    <x-dashboard::page-header
        :title="__('dashboard::dashboard.categories.title')"
        :subtitle="__('dashboard::dashboard.categories.subtitle')" />

    <div class="grid gap-6 lg:grid-cols-2">
        @foreach ([
            ['title' => __('dashboard::dashboard.categories.expense'), 'rows' => $expense_system, 'badge' => __('dashboard::dashboard.categories.system')],
            ['title' => __('dashboard::dashboard.categories.income'),  'rows' => $income_system,  'badge' => __('dashboard::dashboard.categories.system')],
        ] as $bucket)
            <section class="rounded-2xl border border-gray-100 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                    <h2 class="text-base font-semibold text-gray-900">{{ $bucket['title'] }}</h2>
                    <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-500">
                        {{ $bucket['badge'] }}
                    </span>
                </div>
                <ul class="divide-y divide-gray-100">
                    @forelse ($bucket['rows'] as $cat)
                        <li class="flex items-center gap-3 px-6 py-3">
                            <span class="inline-flex h-7 w-7 items-center justify-center rounded-md text-white text-xs font-semibold"
                                  style="background-color: {{ $cat->color ?? '#465fff' }}">
                                {{ mb_strtoupper(mb_substr($cat->name, 0, 1)) }}
                            </span>
                            <span class="flex-1 text-sm font-medium text-gray-900">
                                {{ $cat->localizedName(app()->getLocale()) }}
                            </span>
                        </li>
                    @empty
                        <li class="px-6 py-8 text-center text-sm text-gray-500">—</li>
                    @endforelse
                </ul>
            </section>
        @endforeach
    </div>
@endsection
