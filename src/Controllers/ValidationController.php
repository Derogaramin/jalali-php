<?php

declare(strict_types=1);

/**
 * Controller responsible for date validation.
 *
 * The controller wraps the underlying {@see DateValidator} and
 * dispatches a {@see DateValidatedEvent} for every validation
 * attempt, so listeners can audit failure rates or surface
 * aggregate statistics.
 */

namespace Jalali\Controllers;

use Jalali\Event\DateValidatedEvent;
use Jalali\Event\EventDispatcherInterface;
use Jalali\Validator\DateValidator;
use Jalali\Validator\ValidationResult;

final readonly class ValidationController
{
    public function __construct(
        private DateValidator $validator,
        private EventDispatcherInterface $dispatcher,
    ) {
    }

    /**
     * Validate a Jalali date triple and dispatch the corresponding event.
     *
     * @param int $year  Year.
     * @param int $month Month.
     * @param int $day   Day.
     *
     * @return ValidationResult
     */
    public function validate(int $year, int $month, int $day): ValidationResult
    {
        $result = $this->validator->validate($year, $month, $day);
        $this->dispatcher->dispatch(new DateValidatedEvent(
            $year,
            $month,
            $day,
            $result->valid,
            $result->reason,
            $result->maxDay,
        ));
        return $result;
    }
}
