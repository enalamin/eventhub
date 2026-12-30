@props(['user' => null, 'name' => null, 'colour' => null, 'size' => 'md', 'ring' => false])

@php
    $name = $name ?? $user?->name ?? '?';
    $colour = $colour ?? $user?->avatar_colour ?? abs(crc32($name)) % 6;

    $initials = $initials ?? null;
    if ($user && $user->initials) {
        $initials = $user->initials;
    } else {
        $words = preg_split('/\s+/', trim($name)) ?: ['?'];
        $initials = count($words) === 1
            ? mb_strtoupper(mb_substr($words[0], 0, 2))
            : mb_strtoupper(mb_substr($words[0], 0, 1).mb_substr(end($words), 0, 1));
    }

    $sizes = [
        'xs' => 'w-6 h-6 text-[0.6rem]',
        'sm' => 'w-8 h-8 text-[0.7rem]',
        'md' => 'w-10 h-10 text-xs',
        'lg' => 'w-14 h-14 text-base',
        'xl' => 'w-20 h-20 text-xl',
    ];
@endphp

<span {{ $attributes->class([
    'avatar avatar-'.$colour,
    $sizes[$size] ?? $sizes['md'],
    'ring-2 ring-white' => $ring,
]) }} aria-hidden="true">{{ $initials }}</span>
