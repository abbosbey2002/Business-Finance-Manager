@extends('dashboard::layouts.app')

@section('title', __('dashboard::dashboard.settings.title'))

@section('content')
    <x-dashboard::page-header
        :title="__('dashboard::dashboard.settings.title')"
        :subtitle="__('dashboard::dashboard.settings.subtitle')" />

    @if (session('toast'))
        <div class="mb-6 rounded-lg border p-4 text-sm
                    {{ session('toast.type') === 'error'
                        ? 'border-rose-200 bg-rose-50 text-rose-700'
                        : 'border-emerald-200 bg-emerald-50 text-emerald-700' }}">
            {{ session('toast.message') }}
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Company --}}
        <section class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold text-gray-900">
                {{ __('dashboard::dashboard.settings.company') }}
            </h2>
            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between">
                    <dt class="text-gray-500">Name</dt>
                    <dd class="font-medium text-gray-900">{{ $company?->name ?? '—' }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-500">Currency</dt>
                    <dd class="font-medium text-gray-900">{{ $company?->default_currency ?? 'UZS' }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-500">Timezone</dt>
                    <dd class="font-medium text-gray-900">{{ $company?->timezone ?? 'Asia/Tashkent' }}</dd>
                </div>
            </dl>
        </section>

        {{-- Telegram binding + 2FA toggle --}}
        <section class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-gray-900">
                    {{ __('dashboard::dashboard.settings.telegram') }}
                </h2>
                @if ($user->telegram_id !== null)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">
                        ✓ {{ __('auth::messages.telegram.linked') }}
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600">
                        {{ __('auth::messages.telegram.not_linked') }}
                    </span>
                @endif
            </div>

            @if ($user->telegram_id !== null)
                <p class="mt-3 text-xs text-gray-500">
                    Telegram ID: <code class="rounded bg-gray-50 px-1.5 py-0.5">{{ $user->telegram_id }}</code>
                </p>

                <form method="POST" action="{{ route('auth.telegram.destroy') }}" class="mt-4">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-sm font-medium text-rose-700 hover:bg-rose-100">
                        {{ __('auth::messages.telegram.unlink') }}
                    </button>
                </form>

                {{-- 2FA toggle --}}
                <div class="mt-6 flex items-center justify-between rounded-lg bg-gray-50 p-4">
                    <div>
                        <p class="text-sm font-medium text-gray-900">2FA</p>
                        <p class="text-xs text-gray-500">
                            {{ $user->two_factor_enabled
                                ? __('auth::messages.two_factor.enabled')
                                : __('auth::messages.two_factor.disabled') }}
                        </p>
                    </div>
                    <form method="POST" action="{{ route('auth.telegram.2fa.toggle') }}">
                        @csrf
                        <button type="submit"
                                class="rounded-lg px-3 py-1.5 text-sm font-medium transition
                                       {{ $user->two_factor_enabled
                                            ? 'bg-emerald-500 text-white hover:bg-emerald-600'
                                            : 'border border-gray-200 text-gray-700 hover:bg-white' }}">
                            {{ $user->two_factor_enabled ? 'ON' : 'OFF' }}
                        </button>
                    </form>
                </div>
            @else
                @if ($link_token !== null && config('services.telegram_bot.username'))
                    @php
                        $deepLink = 'https://t.me/'.config('services.telegram_bot.username').'?start='.$link_token->token;
                    @endphp
                    <p class="mt-3 text-sm text-gray-600">
                        {{ __('dashboard::dashboard.settings.telegram_not_linked') }}
                    </p>
                    <a href="{{ $deepLink }}" target="_blank" rel="noopener"
                       class="mt-4 inline-flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600">
                        {{ __('auth::messages.telegram.open_telegram') }}
                    </a>
                    <form method="POST" action="{{ route('auth.telegram.refresh') }}" class="mt-2">
                        @csrf
                        <button type="submit"
                                class="text-xs font-medium text-brand-500 hover:text-brand-600">
                            {{ __('auth::messages.telegram.refresh') }}
                        </button>
                    </form>
                @else
                    <p class="mt-3 rounded-lg bg-gray-50 p-3 text-xs text-gray-500">
                        {{ __('auth::messages.telegram.bot_unconfigured') }}
                    </p>
                @endif
            @endif
        </section>

        {{-- Devices / sessions --}}
        <section class="rounded-2xl border border-gray-100 bg-white shadow-sm lg:col-span-2">
            <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">
                        {{ __('auth::messages.devices.title') }}
                    </h2>
                    <p class="mt-0.5 text-xs text-gray-500">
                        {{ __('auth::messages.devices.subtitle') }}
                    </p>
                </div>
                @if ($devices->count() > 1)
                    <form method="POST" action="{{ route('auth.devices.destroy-others') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            {{ __('auth::messages.devices.revoke_others') }}
                        </button>
                    </form>
                @endif
            </div>

            @if ($devices->isEmpty())
                <p class="px-6 py-8 text-center text-sm text-gray-500">
                    {{ __('auth::messages.devices.empty') }}
                </p>
            @else
                <ul class="divide-y divide-gray-100">
                    @foreach ($devices as $device)
                        <li class="flex items-center justify-between px-6 py-4">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <p class="text-sm font-medium text-gray-900">
                                        {{ $device->browser }} · {{ $device->device }}
                                    </p>
                                    @if ($device->is_current)
                                        <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">
                                            {{ __('auth::messages.devices.this_device') }}
                                        </span>
                                    @endif
                                </div>
                                <p class="mt-1 text-xs text-gray-500">
                                    {{ $device->ip ?? '—' }} ·
                                    {{ __('auth::messages.devices.last_active') }}:
                                    {{ $device->last_active_at->diffForHumans() }}
                                </p>
                            </div>
                            @if (! $device->is_current)
                                <form method="POST" action="{{ route('auth.devices.destroy', $device->id) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-100">
                                        {{ __('auth::messages.devices.revoke') }}
                                    </button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Language --}}
        <section class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm lg:col-span-2">
            <h2 class="text-base font-semibold text-gray-900">
                {{ __('dashboard::dashboard.settings.language') }}
            </h2>
            <p class="mt-2 text-sm text-gray-500">
                Current: <span class="font-semibold text-gray-900">{{ strtoupper(app()->getLocale()) }}</span>
            </p>
            <div class="mt-3 flex gap-2">
                @foreach (['uz' => "O'zbekcha", 'ru' => 'Русский', 'en' => 'English'] as $code => $label)
                    <a href="?lang={{ $code }}"
                       class="rounded-lg border px-3 py-1.5 text-sm transition
                              {{ app()->getLocale() === $code ? 'border-brand-500 bg-brand-50 text-brand-700' : 'border-gray-200 text-gray-600 hover:bg-gray-50' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </section>
    </div>
@endsection
