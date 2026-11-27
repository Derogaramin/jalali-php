<?php

declare(strict_types=1);

/**
 * Result of a calendar conversion.
 *
 * The result carries both the source triplet (so callers can audit what
 * was fed in) and the produced triplet, plus a flag describing the
 * direction of the conversion. The class is intentionally immutable.
 */

namespace Jalali\Converter;

final readonly class ConversionResult
{
    /**
     * @param int   $sourceYear  Source year.
     * @param int   $sourceMonth Source month.
     * @param int   $sourceDay   Source day.
     * @param int   $targetYear  Produced year.
     * @param int   $targetMonth Produced month.
     * @param int   $targetDay   Produced day.
     * @param string $direction  Either 'to_jalali' or 'to_gregorian'.
     */
    public function __construct(
        public int $sourceYear,
        public int $sourceMonth,
        public int $sourceDay,
        public int $targetYear,
        public int $targetMonth,
        public int $targetDay,
        public string $direction,
    ) {
    }

    /**
     * The converted triplet as a 3-tuple `[year, month, day]`.
     *
     * @return array{0:int,1:int,2:int}
     */
    public function target(): array
    {
        return [$this->targetYear, $this->targetMonth, $this->targetDay];
    }

    /**
     * The source triplet as a 3-tuple `[year, month, day]`.
     *
     * @return array{0:int,1:int,2:int}
     */
    public function source(): array
    {
        return [$this->sourceYear, $this->sourceMonth, $this->sourceDay];
    }

    /**
     * Format the converted triplet as `Y<sep>M<sep>D`.
     *
     * @param string $separator Separator placed between components.
     *
     * @return string
     */
    public function toString(string $separator = '/'): string
    {
        return \sprintf(
            '%04d%s%02d%s%02d',
            $this->targetYear,
            $separator,
            $this->targetMonth,
            $separator,
            $this->targetDay,
        );
    }
}
