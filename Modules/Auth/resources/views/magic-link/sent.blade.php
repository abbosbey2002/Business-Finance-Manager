@extends('auth::layouts.auth')

@section('title', __('auth::messages.magic_link.sent_title'))

@section('content')
    <div class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-brand-50 text-2xl text-brand-500">
        ✉
    </div>
    <h1 class="mt-6 text-3xl font-semibold text-gray-900">
        {{ __('auth::messages.magic_link.sent_title') }}
    </h1>

    @if ($rate_limited ?? false)
        <p class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
            {{ __('auth::messages.magic_link.sent_rate_limited') }}
        </p>
    @else
        <p class="mt-3 text-base text-gray-500">
            {{ __('auth::messages.magic_link.sent_subtitle', ['email' => $email]) }}
        </p>
    @endif

    <div class="mt-8 flex flex-col gap-2 text-sm">
        <a href="{{ route('auth.login') }}"
           class="text-brand-500 hover:text-brand-600">
            ← {{ __('auth::messages.login.title') }}
        </a>
    </div>
@endsection
