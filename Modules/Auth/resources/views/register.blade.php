@extends('auth::layouts.auth')

@section('title', __('auth::messages.register.title'))

@section('content')
    <h1 class="text-3xl font-semibold text-gray-900">{{ __('auth::messages.register.title') }}</h1>
    <p class="mt-2 text-base text-gray-500">{{ __('auth::messages.register.subtitle') }}</p>

    @if ($errors->any())
        <div class="mt-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('auth.register') }}" class="mt-8 space-y-5">
        @csrf

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="name" class="mb-1.5 block text-sm font-medium text-gray-700">
                    {{ __('auth::messages.register.name') }}
                </label>
                <input id="name" name="name" type="text" required autofocus
                       value="{{ old('name') }}"
                       class="block w-full rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring focus:ring-brand-500/10">
            </div>

            <div>
                <label for="company_name" class="mb-1.5 block text-sm font-medium text-gray-700">
                    {{ __('auth::messages.register.company_name') }}
                </label>
                <input id="company_name" name="company_name" type="text" required
                       value="{{ old('company_name') }}"
                       class="block w-full rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring focus:ring-brand-500/10">
            </div>
        </div>

        <div>
            <label for="email" class="mb-1.5 block text-sm font-medium text-gray-700">
                {{ __('auth::messages.register.email') }}
            </label>
            <input id="email" name="email" type="email" required
                   value="{{ old('email') }}"
                   class="block w-full rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring focus:ring-brand-500/10">
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="password" class="mb-1.5 block text-sm font-medium text-gray-700">
                    {{ __('auth::messages.register.password') }}
                </label>
                <input id="password" name="password" type="password" required autocomplete="new-password"
                       class="block w-full rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring focus:ring-brand-500/10">
            </div>

            <div>
                <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-gray-700">
                    {{ __('auth::messages.register.password_confirmation') }}
                </label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                       class="block w-full rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring focus:ring-brand-500/10">
            </div>
        </div>

        <button type="submit"
                class="inline-flex w-full items-center justify-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
            {{ __('auth::messages.register.submit') }}
        </button>
    </form>

    <p class="mt-8 text-center text-sm text-gray-500">
        {{ __('auth::messages.register.have_account') }}
        <a href="{{ route('auth.login') }}" class="font-medium text-brand-500 hover:text-brand-600">
            {{ __('auth::messages.register.login_link') }}
        </a>
    </p>
@endsection
