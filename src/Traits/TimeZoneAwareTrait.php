<?php

declare(strict_types=1);

/**
 * Trait that adds timezone-aware behaviour to a class.
 *
 * The trait exposes a `timezone()` accessor and a `withTimezone()`
 * builder that returns a clone of the object with a different
 * timezone. It is intended for immutable services that need to
 * carry a timezone alongside their other state.
 *
 * Properties are declared as `protected readonly` so consuming
 * classes can set them once in their constructor and never again.
 */

namespace Jalali\Traits;

trait TimeZoneAwareTrait
{
    protected ?\DateTimeZone $timezone = null;

    /**
     * Return the DateTimeZone currently associated with the object,
     * or null when the default PHP timezone should be used.
     *
     * @return \DateTimeZone|null
     */
    public function timezone(): ?\DateTimeZone
    {
        return $this->timezone;
    }

    /**
     * Apply the timezone to PHP's default setting and return the
     * previous value so callers can restore it.
     *
     * @return string Previous default timezone name.
     */
    public function applyTimezone(): string
    {
        $previous = \date_default_timezone_get();
        if ($this->timezone !== null) {
            \date_default_timezone_set($this->timezone->getName());
        }
        return $previous;
    }

    /**
     * Return a clone with the timezone replaced.
     *
     * @param \DateTimeZone|string|null $timezone New timezone.
     *
     * @return static
     */
    public function withTimezone(\DateTimeZone|string|null $timezone): static
    {
        $clone = clone $this;
        $clone->timezone = \is_string($timezone)
            ? new \DateTimeZone($timezone === '' ? 'Asia/Tehran' : $timezone)
            : $timezone;
        return $clone;
    }
}
