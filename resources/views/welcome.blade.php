<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark:bg-gray-900">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name', 'Business Finance Manager') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 font-outfit text-gray-800 antialiased">
    <main class="mx-auto flex min-h-screen max-w-3xl flex-col items-center justify-center px-6 py-16">
        <div class="w-full rounded-2xl border border-gray-200 bg-white p-10 shadow-sm">
            <span class="inline-flex rounded-full bg-brand-50 px-3 py-1 text-xs font-medium text-brand-500">
                Phase 1 — Foundation
            </span>
            <h1 class="mt-6 text-title-md font-semibold text-gray-900">
                {{ config('app.name') }}
            </h1>
            <p class="mt-3 text-base text-gray-500">
                Telegram + dashboard moliyaviy boshqaruv platformasi. Stack tirik:
                Laravel {{ app()->version() }} · PHP {{ PHP_VERSION }} ·
                {{ config('database.default') }} · queue: {{ config('queue.default') }}.
            </p>
            <dl class="mt-8 grid grid-cols-2 gap-4 sm:grid-cols-3">
                <div class="rounded-lg border border-gray-100 bg-gray-50 p-4">
                    <dt class="text-xs uppercase tracking-wide text-gray-400">Environment</dt>
                    <dd class="mt-1 font-semibold text-gray-900">{{ app()->environment() }}</dd>
                </div>
                <div class="rounded-lg border border-gray-100 bg-gray-50 p-4">
                    <dt class="text-xs uppercase tracking-wide text-gray-400">Locale</dt>
                    <dd class="mt-1 font-semibold text-gray-900">{{ app()->getLocale() }}</dd>
                </div>
                <div class="rounded-lg border border-gray-100 bg-gray-50 p-4">
                    <dt class="text-xs uppercase tracking-wide text-gray-400">Timezone</dt>
                    <dd class="mt-1 font-semibold text-gray-900">{{ config('app.timezone') }}</dd>
                </div>
            </dl>
            <p class="mt-8 text-sm text-gray-400">
                Ushbu sahifa Phase 1 quality-gate uchun — keyingi phase'larda almashtiriladi.
            </p>
        </div>
    </main>
</body>
</html>
