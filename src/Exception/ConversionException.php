<?php

declare(strict_types=1);

/**
 * Thrown when the converter receives input it cannot turn into a valid date
 * of the target calendar.
 *
 * Examples: negative timestamps, out-of-range Gregorian months, or partial
 * conversion failures where the algorithm produced an impossible result.
 */

namespace Jalali\Exception;

final class ConversionException extends JalaliException
{
    /**
     * Build a conversion failure describing both the offending input and
     * the direction of the conversion.
     *
     * @param string $direction Either "to_jalali" or "to_gregorian".
     * @param string $detail    Human readable explanation of the failure.
     * @param array<int,int>  $input Triplet [year, month, day] that failed.
     *
     * @return self
     */
    public static function for(string $direction, string $detail, array $input): self
    {
        return new self(
            \sprintf(
                'Conversion %s failed for input [%d, %d, %d]: %s',
                $direction,
                $input[0] ?? 0,
                $input[1] ?? 0,
                $input[2] ?? 0,
                $detail,
            ),
        );
    }
}
