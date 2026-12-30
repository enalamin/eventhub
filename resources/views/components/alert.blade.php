@props(['variant' => 'info'])

@php
    $variants = [
        'success' => ['bg' => 'bg-emerald-50 border-emerald-200 text-emerald-800', 'icon' => 'check-circle', 'iconColour' => 'text-emerald-600'],
        'error' => ['bg' => 'bg-rose-50 border-rose-200 text-rose-800', 'icon' => 'alert-circle', 'iconColour' => 'text-rose-600'],
        'warning' => ['bg' => 'bg-amber-50 border-amber-200 text-amber-800', 'icon' => 'alert-triangle', 'iconColour' => 'text-amber-600'],
        'info' => ['bg' => 'bg-brand-50 border-brand-200 text-brand-900', 'icon' => 'info', 'iconColour' => 'text-brand-600'],
    ];

    $style = $variants[$variant] ?? $variants['info'];
@endphp

<div {{ $attributes->class(['flex items-start gap-3 rounded-xl border px-4 py-3 text-sm', $style['bg']]) }} role="alert">
    <x-icon :name="$style['icon']" class="w-5 h-5 flex-none mt-px {{ $style['iconColour'] }}" />
    <div class="min-w-0 flex-1">{{ $slot }}</div>
</div>
