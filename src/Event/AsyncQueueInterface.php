<?php

declare(strict_types=1);

/**
 * Contract for an asynchronous event queue.
 *
 * Events implementing {@see QueueableEventInterface} are pushed onto
 * the queue by the dispatcher instead of being dispatched immediately.
 * A separate worker then drains the queue and dispatches each event
 * synchronously.
 *
 * The interface deliberately does not prescribe a storage backend:
 * callers can back the queue with an in-memory array (default), a
 * database table, Redis, etc. The only requirement is that
 * `enqueue()` accepts an event and `drain()` dispatches every pending
 * event through the dispatcher.
 */

namespace Jalali\Event;

interface AsyncQueueInterface
{
    /**
     * Add an event to the queue.
     *
     * @param EventInterface $event Event to enqueue.
     *
     * @return void
     */
    public function enqueue(EventInterface $event): void;

    /**
     * Dispatch every event currently in the queue, in FIFO order.
     * Returns the number of events processed.
     *
     * @param EventDispatcherInterface $dispatcher Dispatcher used to
     *                                           process each event.
     *
     * @return int
     */
    public function drain(EventDispatcherInterface $dispatcher): int;

    /**
     * Number of events currently pending in the queue.
     *
     * @return int
     */
    public function pending(): int;
}
