<?php

declare(strict_types=1);

/**
 * Outcome of a Jalali date validation.
 *
 * The result is always a value object: either `valid()` returns `true`
 * and the caller can trust the date, or `false` together with a
 * populated {@see InvalidReason} describing why. The class is immutable
 * and carries the original input so callers do not need to keep it
 * around separately.
 */

namespace Jalali\Validator;

final readonly class ValidationResult
{
    private function __construct(
        public bool $valid,
        public int $year,
        public int $month,
        public int $day,
        public ?InvalidReason $reason = null,
        public ?int $maxDay = null,
    ) {
    }

    /**
     * Build a successful result.
     *
     * @param int $year  Validated year.
     * @param int $month Validated month.
     * @param int $day   Validated day.
     *
     * @return self
     */
    public static function valid(int $year, int $month, int $day): self
    {
        return new self(true, $year, $month, $day);
    }

    /**
     * Build a failure result.
     *
     * @param int                $year   Year supplied to the validator.
     * @param int                $month  Month supplied to the validator.
     * @param int                $day    Day supplied to the validator.
     * @param InvalidReason      $reason Reason the validation failed.
     * @param int|null           $maxDay Maximum allowed day, when applicable.
     *
     * @return self
     */
    public static function invalid(int $year, int $month, int $day, InvalidReason $reason, ?int $maxDay = null): self
    {
        return new self(false, $year, $month, $day, $reason, $maxDay);
    }

    /**
     * Convert the result into a human-readable string, useful for
     * surfacing validation failures to end users.
     *
     * @return string
     */
    public function toString(): string
    {
        if ($this->valid) {
            return \sprintf('Valid Jalali date %04d/%02d/%02d', $this->year, $this->month, $this->day);
        }
        return \sprintf(
            'Invalid Jalali date %04d/%02d/%02d: %s%s',
            $this->year,
            $this->month,
            $this->day,
            $this->reason?->description() ?? 'unknown reason',
            $this->maxDay === null ? '' : \sprintf(' (max %d)', $this->maxDay),
        );
    }
}
