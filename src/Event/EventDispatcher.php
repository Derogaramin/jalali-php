<?php

declare(strict_types=1);

/**
 * Lightweight in-process event dispatcher.
 *
 * The dispatcher keeps listeners in a priority-ordered map keyed by
 * event class name. Dispatch looks up the listeners for the exact
 * class of the event (no parent-class resolution) and invokes them
 * in priority order, stopping early when {@see EventInterface::isPropagationStopped()}
 * returns true.
 *
 * An optional {@see AsyncQueueInterface} may be attached: events
 * implementing {@see QueueableEventInterface} are pushed onto the
 * queue instead of being dispatched synchronously, allowing callers
 * to defer their processing until the queue is drained.
 */

namespace Jalali\Event;

final class EventDispatcher implements EventDispatcherInterface
{
    /**
     * Map of event class => array of [priority, listener] pairs.
     *
     * @var array<string, array<int, array{0:int, 1:callable}>>
     */
    private array $listeners = [];

    /**
     * @param AsyncQueueInterface|null $queue Optional async queue. When
     *                                       present, queueable events are
     *                                       pushed instead of dispatched
     *                                       synchronously.
     */
    public function __construct(
        private readonly ?AsyncQueueInterface $queue = null,
    ) {
    }

    /** {@inheritdoc} */
    public function subscribe(string $eventClass, callable $listener, ListenerPriority|int $priority = ListenerPriority::Normal): void
    {
        $priorityValue = $priority instanceof ListenerPriority ? $priority->value : $priority;
        $this->listeners[$eventClass][] = [$priorityValue, $listener];
    }

    /** {@inheritdoc} */
    public function subscribeSubscriber(SubscriberInterface $subscriber): void
    {
        foreach ($subscriber::subscriptions() as $eventClass => $definition) {
            $this->registerSubscriptionDefinition($eventClass, $definition);
        }
    }

    /**
     * Wire up a single subscription definition returned by a subscriber.
     *
     * @param string $eventClass  Event class to subscribe to.
     * @param mixed  $definition  Definition (callable, [callable, priority], or list thereof).
     *
     * @return void
     */
    private function registerSubscriptionDefinition(string $eventClass, mixed $definition): void
    {
        if (\is_callable($definition)) {
            $this->subscribe($eventClass, $definition);
            return;
        }
        if (\is_array($definition) && isset($definition[0]) && \is_callable($definition[0])) {
            $priority = $definition[1] ?? ListenerPriority::Normal;
            $this->subscribe($eventClass, $definition[0], $priority);
            return;
        }
        if (\is_array($definition)) {
            foreach ($definition as $inner) {
                $this->registerSubscriptionDefinition($eventClass, $inner);
            }
        }
    }

    /** {@inheritdoc} */
    public function dispatch(EventInterface $event): EventInterface
    {
        if ($this->queue !== null && $event instanceof QueueableEventInterface) {
            $this->queue->enqueue($event);
            return $event;
        }
        return $this->dispatchNow($event);
    }

    /** {@inheritdoc} */
    public function dispatchNow(EventInterface $event): EventInterface
    {
        $class = $event::class;
        $listeners = $this->listeners[$class] ?? [];
        if (empty($listeners)) {
            return $event;
        }
        // Sort by priority descending (stable: ties preserve insertion order).
        \usort($listeners, static fn (array $a, array $b) => $b[0] <=> $a[0]);

        foreach ($listeners as [, $listener]) {
            $event = $listener($event);
            if ($event->isPropagationStopped()) {
                break;
            }
        }
        return $event;
    }

    /**
     * Return the number of listeners registered for the given event
     * class. Useful for testing and debugging.
     *
     * @param string $eventClass Fully-qualified event class name.
     *
     * @return int
     */
    public function listenerCount(string $eventClass): int
    {
        return \count($this->listeners[$eventClass] ?? []);
    }
}
