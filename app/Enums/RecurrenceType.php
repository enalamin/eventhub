<?php

namespace App\Enums;

/**
 * How an event repeats.
 *
 * "none" is a one-off event. The remaining rules are materialised into
 * concrete occurrences when the event is saved.
 */
enum RecurrenceType: string
{
    case None = 'none';
    case Weekly = 'weekly';
    case Monthly = 'monthly';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::None => 'One-off',
            self::Weekly => 'Weekly',
            self::Monthly => 'Monthly',
            self::Custom => 'Custom interval',
        };
    }

    /**
     * Whether this rule produces more than one date.
     */
    public function isRecurring(): bool
    {
        return $this !== self::None;
    }

    /**
     * The rules offered in the event builder.
     *
     * @return list<self>
     */
    public static function options(): array
    {
        return [self::None, self::Weekly, self::Monthly, self::Custom];
    }
}
