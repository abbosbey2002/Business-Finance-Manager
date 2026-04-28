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
    <div class="grid min-h-screen lg:grid-cols-2">
        <main class="flex items-center justify-center px-6 py-16">
            <div class="w-full max-w-md">
                <a href="/" class="mb-10 inline-flex items-center gap-2 text-sm font-medium text-brand-500">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-brand-500 text-white">∑</span>
                    {{ config('app.name') }}
                </a>

                @yield('content')
            </div>
        </main>

        <aside class="hidden bg-gradient-to-br from-brand-500 via-brand-600 to-purple-700 lg:block">
            <div class="flex h-full flex-col justify-between p-12 text-white">
                <div></div>
                <div class="max-w-md">
                    <p class="text-3xl font-semibold leading-tight">
                        Tilingizda gapiring &mdash; biz raqamlarni hisoblaymiz.
                    </p>
                    <p class="mt-4 text-base text-white/80">
                        Telegram orqali daromad va xarajatlarni ovoz yoki matnda yozing. Dashboard'da hisobotlar, kategoriyalar va kelajakka prognoz.
                    </p>
                </div>
                <p class="text-xs text-white/60">© {{ date('Y') }} {{ config('app.name') }}</p>
            </div>
        </aside>
    </div>
</body>
</html>
