@props(['title', 'description' => null, 'icon' => '◯'])

<div class="flex flex-col items-center justify-center py-14 text-center">
    <div class="mb-4 inline-flex h-12 w-12 items-center justify-center rounded-full bg-brand-50 text-2xl text-brand-500">
        {{ $icon }}
    </div>
    <h3 class="text-base font-semibold text-gray-900">{{ $title }}</h3>
    @if ($description)
        <p class="mt-2 max-w-md text-sm text-gray-500">{{ $description }}</p>
    @endif
    @isset($cta)
        <div class="mt-5">{{ $cta }}</div>
    @endisset
</div>
