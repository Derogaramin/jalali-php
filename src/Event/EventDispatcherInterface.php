<?php

declare(strict_types=1);

/**
 * Contract for an event dispatcher.
 *
 * The interface mirrors the operations exposed by PSR-14 while
 * remaining entirely internal: `subscribe()` registers a listener
 * for a specific event class, `subscribeSubscriber()` wires up a
 * {@see SubscriberInterface}, and `dispatch()` triggers the chain.
 */

namespace Jalali\Event;

interface EventDispatcherInterface
{
    /**
     * Register a listener for the given event class.
     *
     * @param string                 $eventClass Fully-qualified class name of the event.
     * @param callable               $listener   Invokable listener.
     * @param ListenerPriority|int   $priority   Execution priority; higher runs first.
     *
     * @return void
     */
    public function subscribe(string $eventClass, callable $listener, ListenerPriority|int $priority = ListenerPriority::Normal): void;

    /**
     * Register all subscriptions declared by a subscriber.
     *
     * @param SubscriberInterface $subscriber Subscriber instance whose static
     *                                        `subscriptions()` method is consulted.
     *
     * @return void
     */
    public function subscribeSubscriber(SubscriberInterface $subscriber): void;

    /**
     * Dispatch an event to all registered listeners.
     *
     * When the dispatcher is configured with an async queue and the
     * event is queueable, the event is pushed onto the queue instead
     * of being processed synchronously.
     *
     * @template T of EventInterface
     *
     * @param T $event Event to dispatch.
     *
     * @return T The event after every listener has had a chance to
     *           modify or stop it.
     */
    public function dispatch(EventInterface $event): EventInterface;

    /**
     * Dispatch an event synchronously, bypassing any async queue.
     *
     * Used internally by {@see AsyncQueueInterface::drain()} to ensure
     * queued events are actually processed instead of being re-enqueued.
     *
     * @template T of EventInterface
     *
     * @param T $event Event to dispatch.
     *
     * @return T
     */
    public function dispatchNow(EventInterface $event): EventInterface;
}
