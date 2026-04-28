@extends('auth::layouts.auth')

@section('title', __('auth::messages.login.title'))

@section('content')
    <h1 class="text-3xl font-semibold text-gray-900">{{ __('auth::messages.login.title') }}</h1>
    <p class="mt-2 text-base text-gray-500">{{ __('auth::messages.login.subtitle') }}</p>

    @if ($errors->any())
        <div class="mt-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Tabs: Password / Magic link --}}
    <div x-data="{ tab: 'password' }" class="mt-8">
        <div role="tablist" class="grid grid-cols-2 rounded-lg bg-gray-100 p-1 text-sm font-medium">
            <button type="button"
                    @click="tab = 'password'"
                    :class="tab === 'password' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-700'"
                    class="rounded-md px-3 py-2 transition">
                {{ __('auth::messages.login.tabs.password') }}
            </button>
            <button type="button"
                    @click="tab = 'magic'"
                    :class="tab === 'magic' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-700'"
                    class="rounded-md px-3 py-2 transition">
                {{ __('auth::messages.login.tabs.magic_link') }}
            </button>
        </div>

        {{-- Password panel --}}
        <form x-show="tab === 'password'" x-cloak
              method="POST" action="{{ route('auth.login') }}" class="mt-6 space-y-5">
            @csrf
            <div>
                <label for="email" class="mb-1.5 block text-sm font-medium text-gray-700">
                    {{ __('auth::messages.login.email') }}
                </label>
                <input id="email" name="email" type="email" required autofocus
                       value="{{ old('email') }}"
                       class="block w-full rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring focus:ring-brand-500/10">
            </div>
            <div>
                <label for="password" class="mb-1.5 block text-sm font-medium text-gray-700">
                    {{ __('auth::messages.login.password') }}
                </label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       class="block w-full rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring focus:ring-brand-500/10">
            </div>
            <label class="flex items-center gap-2 text-sm text-gray-600">
                <input type="checkbox" name="remember" value="1"
                       class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                {{ __('auth::messages.login.remember') }}
            </label>
            <button type="submit"
                    class="inline-flex w-full items-center justify-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                {{ __('auth::messages.login.submit') }}
            </button>
        </form>

        {{-- Magic link panel --}}
        <form x-show="tab === 'magic'" x-cloak
              method="POST" action="{{ route('auth.magic-link.request') }}" class="mt-6 space-y-5">
            @csrf
            <p class="text-sm text-gray-500">{{ __('auth::messages.magic_link.subtitle') }}</p>
            <div>
                <label for="magic-email" class="mb-1.5 block text-sm font-medium text-gray-700">
                    {{ __('auth::messages.login.email') }}
                </label>
                <input id="magic-email" name="email" type="email" required
                       class="block w-full rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring focus:ring-brand-500/10">
            </div>
            <button type="submit"
                    class="inline-flex w-full items-center justify-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                {{ __('auth::messages.magic_link.submit') }}
            </button>
        </form>
    </div>

    <p class="mt-8 text-center text-sm text-gray-500">
        {{ __('auth::messages.login.no_account') }}
        <a href="{{ route('auth.register') }}" class="font-medium text-brand-500 hover:text-brand-600">
            {{ __('auth::messages.login.register_link') }}
        </a>
    </p>
@endsection
