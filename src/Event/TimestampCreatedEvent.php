<?php

declare(strict_types=1);

/**
 * Dispatched when a timestamp is converted into a Jalali timestamp
 * using the equivalent of the legacy `jmktime()` helper. Carries the
 * input Jalali components (hour, minute, second, month, day, year)
 * and the produced Unix timestamp.
 */

namespace Jalali\Event;

use Jalali\Event\AbstractEvent;
use Jalali\Event\QueueableEventInterface;

final class TimestampCreatedEvent extends AbstractEvent implements QueueableEventInterface
{
    /**
     * @param int $hour        Hour supplied to the constructor.
     * @param int $minute      Minute supplied to the constructor.
     * @param int $second      Second supplied to the constructor.
     * @param int $month       Jalali month supplied.
     * @param int $day         Jalali day supplied.
     * @param int $year        Jalali year supplied.
     * @param int $timestamp   Produced Unix timestamp.
     * @param int $scheduledFor Optional scheduling hint.
     */
    public function __construct(
        public readonly int $hour,
        public readonly int $minute,
        public readonly int $second,
        public readonly int $month,
        public readonly int $day,
        public readonly int $year,
        public readonly int $timestamp,
        private readonly int $scheduledFor = 0,
    ) {
    }

    public function scheduledFor(): int
    {
        return $this->scheduledFor;
    }
}
