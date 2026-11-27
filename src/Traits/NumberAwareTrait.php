<?php

declare(strict_types=1);

/**
 * Trait that adds Persian-digit aware behaviour to a class.
 *
 * The trait stores a boolean flag and exposes `persianDigits()` and
 * `withPersianDigits()` so immutable services can carry the digit
 * style alongside their other state without re-implementing the
 * accessors every time.
 */

namespace Jalali\Traits;

trait NumberAwareTrait
{
    protected bool $persianDigits = true;

    /**
     * Whether the object renders numbers using Persian digits.
     *
     * @return bool
     */
    public function persianDigits(): bool
    {
        return $this->persianDigits;
    }

    /**
     * Return a clone with the Persian-digits flag replaced.
     *
     * @param bool $enabled New flag value.
     *
     * @return static
     */
    public function withPersianDigits(bool $enabled): static
    {
        $clone = clone $this;
        $clone->persianDigits = $enabled;
        return $clone;
    }
}
