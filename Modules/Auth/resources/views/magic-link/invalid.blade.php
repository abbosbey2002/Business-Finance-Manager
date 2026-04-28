@extends('auth::layouts.auth')

@section('title', __('auth::messages.magic_link.invalid_title'))

@section('content')
    <div class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-rose-50 text-2xl text-rose-600">
        ✕
    </div>
    <h1 class="mt-6 text-3xl font-semibold text-gray-900">
        {{ __('auth::messages.magic_link.invalid_title') }}
    </h1>
    <p class="mt-3 text-base text-gray-500">
        {{ __('auth::messages.magic_link.invalid_subtitle') }}
    </p>

    <div class="mt-8 flex flex-col gap-3 text-sm">
        <a href="{{ route('auth.login') }}"
           class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2.5 font-medium text-white hover:bg-brand-600">
            {{ __('auth::messages.magic_link.request_new') }}
        </a>
    </div>
@endsection
