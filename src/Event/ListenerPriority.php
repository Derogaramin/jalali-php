<?php

declare(strict_types=1);

/**
 * Priority levels for event listeners.
 *
 * Higher values execute earlier in the dispatch chain. The named
 * constants replace the magic integers used by many third-party
 * dispatchers and make listener registration self-documenting.
 */

namespace Jalali\Event;

enum ListenerPriority: int
{
    /** Earliest execution; reserved for high-importance listeners. */
    case Highest = 100;
    /** Above-default priority. */
    case High = 50;
    /** Default priority used when none is supplied. */
    case Normal = 0;
    /** Below-default priority. */
    case Low = -50;
    /** Latest execution; reserved for cleanup / logging listeners. */
    case Lowest = -100;

    /**
     * Resolve an arbitrary integer into a priority enum, falling back
     * to {@see Normal} when the integer is not a known case. This lets
     * callers supply custom numeric priorities while still using the
     * enum as the canonical type.
     *
     * @param int $value Numeric priority.
     *
     * @return self
     */
    public static function resolve(int $value): self
    {
        foreach (self::cases() as $case) {
            if ($case->value === $value) {
                return $case;
            }
        }
        return self::Normal;
    }
}
