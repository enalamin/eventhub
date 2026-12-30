<?php

namespace App\Enums;

/**
 * The publication lifecycle of an event.
 */
enum EventStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Cancelled = 'cancelled';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Published => 'Published',
            self::Cancelled => 'Cancelled',
            self::Completed => 'Completed',
        };
    }

    /**
     * Only published events are visible to customers.
     */
    public function isVisibleToCustomers(): bool
    {
        return $this === self::Published;
    }

    /**
     * Tailwind classes for the status badge.
     *
     * @return array{0: string, 1: string}
     */
    public function badgeClasses(): array
    {
        return match ($this) {
            self::Draft => ['badge-neutral', 'Draft'],
            self::Published => ['badge-active', 'Published'],
            self::Cancelled => ['badge-suspended', 'Cancelled'],
            self::Completed => ['badge-brand', 'Completed'],
        };
    }
}
