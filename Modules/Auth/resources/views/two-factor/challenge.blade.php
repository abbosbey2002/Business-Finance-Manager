@extends('auth::layouts.auth')

@section('title', __('auth::messages.two_factor.title'))

@section('content')
    <h1 class="text-3xl font-semibold text-gray-900">
        {{ __('auth::messages.two_factor.title') }}
    </h1>
    <p class="mt-2 text-base text-gray-500">
        {{ __('auth::messages.two_factor.subtitle', ['masked' => $masked_telegram]) }}
    </p>

    @if ($errors->any())
        <div class="mt-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    @if (session('toast'))
        <div class="mt-6 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700">
            {{ session('toast.message') }}
        </div>
    @endif

    <form method="POST" action="{{ route('auth.two-factor.verify') }}" class="mt-8 space-y-5"
          x-data
          x-on:input="if ($event.target.value.length === 6) $el.requestSubmit()">
        @csrf
        <div>
            <label for="code" class="mb-1.5 block text-sm font-medium text-gray-700">
                {{ __('auth::messages.two_factor.code') }}
            </label>
            <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}"
                   maxlength="6" required autofocus autocomplete="one-time-code"
                   class="block w-full rounded-lg border border-gray-200 bg-white px-4 py-3 text-center text-2xl font-mono tracking-[.4em] shadow-sm focus:border-brand-500 focus:ring focus:ring-brand-500/10">
        </div>

        <button type="submit"
                class="inline-flex w-full items-center justify-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
            {{ __('auth::messages.two_factor.submit') }}
        </button>
    </form>

    <form method="POST" action="{{ route('auth.two-factor.resend') }}" class="mt-4">
        @csrf
        <button type="submit"
                class="text-sm font-medium text-brand-500 hover:text-brand-600">
            {{ __('auth::messages.two_factor.resend') }}
        </button>
    </form>
@endsection
