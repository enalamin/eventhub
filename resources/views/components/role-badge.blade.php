@props(['role'])

@php
    /** @var \App\Enums\UserRole $role */
    $classes = match ($role) {
        \App\Enums\UserRole::SuperAdmin => 'badge-brand',
        \App\Enums\UserRole::Admin => 'badge-amber',
        \App\Enums\UserRole::Organiser => 'badge-neutral',
        \App\Enums\UserRole::Customer => 'badge-neutral',
    };

    $icons = [
        'super_admin' => 'shield-check',
        'admin' => 'shield',
        'organiser' => 'briefcase',
        'customer' => 'user',
    ];
@endphp

<span {{ $attributes->class(['badge', $classes]) }}>
    <x-icon :name="$icons[$role->value]" class="w-3 h-3" stroke-width="2" />
    {{ $role->label() }}
</span>
