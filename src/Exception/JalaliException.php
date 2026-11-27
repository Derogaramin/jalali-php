<?php

declare(strict_types=1);

/**
 * Base exception for the Jalali library.
 *
 * Every domain-specific error thrown by the Jalali package derives from this
 * class, so callers can catch all library faults with a single
 * `catch (JalaliException $e)` clause while still allowing fine-grained
 * handling of the concrete sub-classes.
 */

namespace Jalali\Exception;

use RuntimeException;

class JalaliException extends RuntimeException
{
    /**
     * Build the exception with a human-readable message and an optional
     * vendor-specific numeric code.
     *
     * @param string  $message  Human readable description of the failure.
     * @param int     $code     Numeric code used for machine triaging.
     * @param \Throwable|null $previous Optional chained cause.
     */
    public function __construct(string $message = '', int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    /**
     * Helper that produces a new instance from a printf-style template.
     *
     * @param string $template Format string consumed by sprintf.
     * @param mixed  ...$args  Values to interpolate into the template.
     *
     * @return static
     */
    public static function format(string $template, mixed ...$args): static
    {
        return new static(\sprintf($template, ...$args));
    }
}
