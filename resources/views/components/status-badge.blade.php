@props(['status'])

<span {{ $attributes->class(['badge', $status === 'active' ? 'badge-active' : 'badge-suspended']) }}>
    <span class="badge-dot"></span>
    {{ $status === 'active' ? 'Active' : 'Suspended' }}
</span>
