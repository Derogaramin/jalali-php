<?php

declare(strict_types=1);

/**
 * Domain model representing a Gregorian date triple alongside the
 * Unix timestamp it was derived from. Used as the source side of
 * conversion operations and as the wire format for interop with
 * PHP's native date functions.
 */

namespace Jalali\Models;

final readonly class GregorianDateModel
{
    public function __construct(
        public int $timestamp,
        public int $year,
        public int $month,
        public int $day,
        public int $hour = 0,
        public int $minute = 0,
        public int $second = 0,
    ) {
    }

    /**
     * @return array{0:int,1:int,2:int}
     */
    public function triple(): array
    {
        return [$this->year, $this->month, $this->day];
    }
}
