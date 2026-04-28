@props([
    'label',
    'amountMinor',
    'currency' => 'UZS',
    'deltaMinor' => null,
    'deltaPct' => null,
    'tone' => 'neutral', // neutral | income | expense
])

@php
    $money = new \App\Support\Money((int) $amountMinor, (string) $currency);
    $toneClasses = [
        'neutral' => 'text-gray-900',
        'income' => 'text-emerald-600',
        'expense' => 'text-rose-600',
    ];
    $isUp = $deltaMinor !== null && $deltaMinor > 0;
    $isDown = $deltaMinor !== null && $deltaMinor < 0;
    // For expenses, "up" is bad; for income, "up" is good. Net stays neutral arrows.
    $deltaTone = match (true) {
        $deltaMinor === null || $deltaMinor === 0 => 'text-gray-400',
        $tone === 'expense' && $isUp => 'text-rose-600',
        $tone === 'expense' && $isDown => 'text-emerald-600',
        $tone === 'income' && $isUp => 'text-emerald-600',
        $tone === 'income' && $isDown => 'text-rose-600',
        $isUp => 'text-emerald-600',
        $isDown => 'text-rose-600',
        default => 'text-gray-400',
    };
    $arrow = $isUp ? '▲' : ($isDown ? '▼' : '·');
@endphp

<div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
    <p class="text-xs font-medium uppercase tracking-wide text-gray-400">{{ $label }}</p>
    <p class="mt-3 text-2xl font-semibold {{ $toneClasses[$tone] }}">
        {{ $money->format() }}
    </p>
    @if ($deltaMinor !== null)
        <p class="mt-2 flex items-center gap-1 text-xs {{ $deltaTone }}">
            <span>{{ $arrow }}</span>
            @if ($deltaPct !== null)
                <span>{{ number_format(abs((float) $deltaPct), 1) }}%</span>
            @else
                <span>{{ (new \App\Support\Money(abs((int) $deltaMinor), (string) $currency))->format() }}</span>
            @endif
            <span class="text-gray-400">{{ __('dashboard::dashboard.overview.kpi.vs_last_month') }}</span>
        </p>
    @endif
</div>
