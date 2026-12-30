@props(['organisation' => null, 'size' => 'md'])

@php
    $sizes = [
        'sm' => 'w-8 h-8 text-[0.7rem]',
        'md' => 'w-10 h-10 text-xs',
        'lg' => 'w-14 h-14 text-base',
    ];
@endphp

<span {{ $attributes->class([
    'inline-flex items-center justify-center font-semibold flex-none rounded-xl avatar-'.($organisation?->colour_index ?? 0),
    $sizes[$size] ?? $sizes['md'],
]) }} aria-hidden="true">{{ $organisation?->initials ?? '--' }}</span>
