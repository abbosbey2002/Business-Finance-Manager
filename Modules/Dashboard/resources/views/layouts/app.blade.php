<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 font-outfit text-gray-800 antialiased">
    <div class="flex min-h-screen" x-data="{ sidebarOpen: false }">
        {{-- Sidebar --}}
        <aside class="fixed inset-y-0 left-0 z-30 w-64 -translate-x-full transform border-r border-gray-200 bg-white transition-transform duration-200 lg:relative lg:translate-x-0"
               :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">
            <div class="flex h-16 items-center gap-3 border-b border-gray-100 px-6">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-brand-500 text-white">∑</span>
                <span class="text-lg font-semibold text-gray-900">{{ config('app.name') }}</span>
            </div>

            <nav class="space-y-1 p-4">
                @php
                    $items = [
                        ['route' => 'dashboard.overview', 'label' => __('dashboard::dashboard.nav.overview'), 'icon' => 'chart'],
                        ['route' => 'dashboard.transactions.index', 'label' => __('dashboard::dashboard.nav.transactions'), 'icon' => 'list'],
                        ['route' => 'dashboard.analytics', 'label' => __('dashboard::dashboard.nav.analytics'), 'icon' => 'trend'],
                        ['route' => 'dashboard.categories', 'label' => __('dashboard::dashboard.nav.categories'), 'icon' => 'tag'],
                        ['route' => 'dashboard.settings', 'label' => __('dashboard::dashboard.nav.settings'), 'icon' => 'gear'],
                    ];
                @endphp

                @foreach ($items as $item)
                    <a href="{{ route($item['route']) }}"
                       class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition
                              {{ request()->routeIs($item['route']) ? 'bg-brand-50 text-brand-600' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
                        <span class="inline-flex h-5 w-5 items-center justify-center text-current opacity-80">●</span>
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
        </aside>

        {{-- Main column --}}
        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Topbar --}}
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-gray-200 bg-white px-4 lg:px-8">
                <button class="text-gray-500 lg:hidden" @click="sidebarOpen = !sidebarOpen">☰</button>

                <div class="hidden lg:block">
                    @auth
                        <p class="text-sm text-gray-500">
                            {{ auth()->user()->currentCompany?->name ?? '—' }}
                        </p>
                    @endauth
                </div>

                <div class="flex items-center gap-4">
                    {{-- Locale switcher --}}
                    <form method="GET" action="" class="text-sm">
                        @foreach (['uz', 'ru', 'en'] as $locale)
                            <a href="?lang={{ $locale }}"
                               class="px-1.5 {{ app()->getLocale() === $locale ? 'font-semibold text-gray-900' : 'text-gray-400 hover:text-gray-700' }}">
                                {{ strtoupper($locale) }}
                            </a>
                        @endforeach
                    </form>

                    @auth
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-medium text-gray-700">{{ auth()->user()->name }}</span>
                            <form method="POST" action="{{ route('auth.logout') }}">
                                @csrf
                                <button type="submit" class="text-xs text-gray-400 hover:text-gray-700">
                                    {{ __('dashboard::dashboard.nav.logout') }}
                                </button>
                            </form>
                        </div>
                    @endauth
                </div>
            </header>

            {{-- Page body --}}
            <main class="flex-1 px-4 py-8 lg:px-8">
                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
