<?php

declare(strict_types=1);

/**
 * Dispatched after a successful Gregorian → Jalali (or Jalali →
 * Gregorian) conversion. Carries both the source and target triplets
 * and the direction, so listeners can audit conversions for logging,
 * caching or analytics without having to inspect the converter.
 */

namespace Jalali\Event;

use Jalali\Event\AbstractEvent;
use Jalali\Event\QueueableEventInterface;

final class DateConvertedEvent extends AbstractEvent implements QueueableEventInterface
{
    /**
     * @param int    $sourceYear  Source year.
     * @param int    $sourceMonth Source month.
     * @param int    $sourceDay   Source day.
     * @param int    $targetYear  Produced year.
     * @param int    $targetMonth Produced month.
     * @param int    $targetDay   Produced day.
     * @param string $direction   Either 'to_jalali' or 'to_gregorian'.
     * @param int    $scheduledFor Optional scheduling hint for the async queue.
     */
    public function __construct(
        public readonly int $sourceYear,
        public readonly int $sourceMonth,
        public readonly int $sourceDay,
        public readonly int $targetYear,
        public readonly int $targetMonth,
        public readonly int $targetDay,
        public readonly string $direction,
        private readonly int $scheduledFor = 0,
    ) {
    }

    public function scheduledFor(): int
    {
        return $this->scheduledFor;
    }

    /**
     * Convenience accessor for the source triplet.
     *
     * @return array{0:int,1:int,2:int}
     */
    public function source(): array
    {
        return [$this->sourceYear, $this->sourceMonth, $this->sourceDay];
    }

    /**
     * Convenience accessor for the target triplet.
     *
     * @return array{0:int,1:int,2:int}
     */
    public function target(): array
    {
        return [$this->targetYear, $this->targetMonth, $this->targetDay];
    }
}
