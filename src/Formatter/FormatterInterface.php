<?php

declare(strict_types=1);

/**
 * Contract for services that render a Unix timestamp into a localised
 * string using a format template.
 *
 * The interface is intentionally minimal: callers supply the format,
 * the timestamp (or null for "now") and optional timezone / digit-style
 * flags, and receive a fully rendered string back.
 */

namespace Jalali\Formatter;

interface FormatterInterface
{
    /**
     * Format the given timestamp using the supplied template.
     *
     * @param string         $format    Format template whose tokens are
     *                                  interpreted by the implementation.
     * @param int|null       $timestamp Unix timestamp; null means "now".
     * @param \DateTimeZone|string|null $timezone Timezone used when
     *                                  decomposing the timestamp; null
     *                                  keeps the current default.
     * @param bool           $persianDigits When true, numeric output is
     *                                  rendered with Persian digits.
     *
     * @return string
     */
    public function format(
        string $format,
        ?int $timestamp = null,
        \DateTimeZone|string|null $timezone = null,
        bool $persianDigits = true,
    ): string;
}
