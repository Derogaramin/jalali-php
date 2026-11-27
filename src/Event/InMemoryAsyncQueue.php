<?php

declare(strict_types=1);

/**
 * In-process implementation of {@see AsyncQueueInterface}.
 *
 * The queue stores events in a simple FIFO array. When `drain()` is
 * invoked it dispatches every event through the supplied dispatcher
 * and clears the queue. The implementation is intentionally not
 * thread-safe: it is meant for single-process scenarios where the
 * "async" semantics are about decoupling dispatch from handling
 * rather than cross-process coordination.
 */

namespace Jalali\Event;

final class InMemoryAsyncQueue implements AsyncQueueInterface
{
    /** @var array<int, EventInterface> */
    private array $events = [];

    /** {@inheritdoc} */
    public function enqueue(EventInterface $event): void
    {
        $this->events[] = $event;
    }

    /** {@inheritdoc} */
    public function drain(EventDispatcherInterface $dispatcher): int
    {
        $count = \count($this->events);
        foreach ($this->events as $event) {
            $dispatcher->dispatchNow($event);
        }
        $this->events = [];
        return $count;
    }

    /** {@inheritdoc} */
    public function pending(): int
    {
        return \count($this->events);
    }
}
