<?php

declare(strict_types=1);

/**
 * Marker interface for events that may be deferred to an async queue.
 *
 * Events implementing this interface declare themselves safe to
 * process at a later point. The dispatcher, when configured with an
 * {@see AsyncQueueInterface}, pushes such events onto the queue
 * instead of dispatching them synchronously.
 */

namespace Jalali\Event;

interface QueueableEventInterface extends EventInterface
{
    /**
     * Optional scheduling hint expressed as a Unix timestamp. The
     * default in-memory queue ignores this, but a persistent backend
     * can use it to delay processing.
     *
     * @return int
     */
    public function scheduledFor(): int;
}
