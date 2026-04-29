@extends('dashboard::layouts.app')

@section('title', __('dashboard::dashboard.onboarding.title'))

@section('content')
    <div class="mx-auto max-w-3xl">
        <div class="mb-8 text-center">
            <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-theme-md">
                <x-dashboard::icon name="building" class="h-6 w-6" />
            </span>
            <h1 class="mt-4 text-2xl font-semibold text-gray-900 dark:text-white">
                {{ __('dashboard::dashboard.onboarding.title') }}
            </h1>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                {!! __('dashboard::dashboard.onboarding.subtitle') !!}
            </p>
        </div>

        @php
            $steps = [
                [
                    'n' => 1,
                    'icon' => 'building',
                    'title' => __('dashboard::dashboard.onboarding.step_one_title'),
                    'body' => __('dashboard::dashboard.onboarding.step_one_body'),
                    'cta' => __('dashboard::dashboard.onboarding.cta_create_company'),
                    'href' => '/companies/create',
                    'active' => true,
                ],
                [
                    'n' => 2,
                    'icon' => 'tag',
                    'title' => __('dashboard::dashboard.onboarding.step_two_title'),
                    'body' => __('dashboard::dashboard.onboarding.step_two_body'),
                    'cta' => null,
                    'href' => null,
                    'active' => false,
                ],
                [
                    'n' => 3,
                    'icon' => 'send',
                    'title' => __('dashboard::dashboard.onboarding.step_three_title'),
                    'body' => __('dashboard::dashboard.onboarding.step_three_body'),
                    'cta' => __('dashboard::dashboard.onboarding.cta_open_settings'),
                    'href' => route('dashboard.settings'),
                    'active' => false,
                ],
            ];
        @endphp

        <ol class="space-y-3">
            @foreach ($steps as $step)
                <li class="flex items-start gap-4 rounded-2xl border bg-white p-5 shadow-sm transition
                           {{ $step['active']
                                ? 'border-brand-200 ring-1 ring-brand-100 dark:border-brand-500/30 dark:bg-gray-900'
                                : 'border-gray-100 dark:border-gray-800 dark:bg-gray-900' }}">
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-sm font-semibold
                                 {{ $step['active']
                                        ? 'bg-brand-500 text-white'
                                        : 'bg-gray-100 text-gray-400 dark:bg-gray-800 dark:text-gray-500' }}">
                        {{ $step['n'] }}
                    </span>
                    <div class="flex-1">
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-white">{{ $step['title'] }}</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $step['body'] }}</p>
                        @if ($step['cta'] && $step['href'])
                            <a href="{{ $step['href'] }}"
                               class="mt-3 inline-flex items-center gap-1.5 rounded-lg
                                      {{ $step['active']
                                            ? 'bg-brand-500 px-4 py-2 text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600'
                                            : 'border border-gray-200 px-3 py-1.5 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800' }}">
                                {{ $step['cta'] }} →
                            </a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
@endsection
