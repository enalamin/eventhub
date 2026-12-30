@props(['size' => 'md', 'withWordmark' => true, 'dark' => false])

@php
    $sizes = ['sm' => 'h-8 w-8 rounded-lg', 'md' => 'h-9 w-9 rounded-xl', 'lg' => 'h-11 w-11 rounded-xl'];
    $textSizes = ['sm' => 'text-lg', 'md' => 'text-lg', 'lg' => 'text-2xl'];
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-2.5']) }}>
    <span class="relative inline-flex items-center justify-center bg-gradient-to-br from-brand-500 via-brand-600 to-accent-600 text-white shadow-sm {{ $sizes[$size] ?? $sizes['md'] }}">
        <svg viewBox="0 0 24 24" fill="none" class="h-[55%] w-[55%]" aria-hidden="true">
            <path d="M4 20V8.5L12 4l8 4.5V20" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M8.5 20v-5.5a3.5 3.5 0 0 1 7 0V20" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </span>
    @if ($withWordmark)
        <span class="{{ $textSizes[$size] ?? 'text-lg' }} font-bold tracking-tight {{ $dark ? 'text-white' : 'text-slate-900' }}">
            {{ config('app.name') }}
        </span>
    @endif
</span>
