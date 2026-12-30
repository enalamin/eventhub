@props(['label', 'value', 'icon' => 'activity', 'hint' => null, 'tone' => 'brand', 'hintTone' => 'muted'])

@php
    $tones = [
        'brand' => 'bg-brand-50 text-brand-600',
        'violet' => 'bg-violet-50 text-violet-600',
        'emerald' => 'bg-emerald-50 text-emerald-600',
        'amber' => 'bg-amber-50 text-amber-600',
        'rose' => 'bg-rose-50 text-rose-600',
        'sky' => 'bg-sky-50 text-sky-600',
    ];

    $hintTones = [
        'muted' => 'text-muted',
        'positive' => 'text-emerald-600',
        'negative' => 'text-rose-600',
        'warning' => 'text-amber-600',
    ];
@endphp

<div {{ $attributes->class(['card p-5']) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm font-medium text-muted">{{ $label }}</p>
        <span class="flex h-9 w-9 items-center justify-center rounded-xl {{ $tones[$tone] ?? $tones['brand'] }}">
            <x-icon :name="$icon" class="w-[1.125rem] h-[1.125rem]" />
        </span>
    </div>
    <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900 tabular-nums">{{ $value }}</p>
    @if ($hint)
        <p class="mt-1 text-xs font-medium {{ $hintTones[$hintTone] ?? 'text-muted' }}">{{ $hint }}</p>
    @endif
</div>
