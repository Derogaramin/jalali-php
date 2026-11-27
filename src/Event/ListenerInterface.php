<?php

declare(strict_types=1);

/**
 * Contract for callable listeners.
 *
 * The interface is intentionally empty: it exists so that callers can
 * type-hint a listener without depending on a specific callable shape.
 * Any invokable object or closure that accepts an {@see EventInterface}
 * and returns the (potentially modified) event satisfies the contract.
 */

namespace Jalali\Event;

interface ListenerInterface
{
    /**
     * @param EventInterface $event The event being dispatched.
     *
     * @return EventInterface The event, possibly modified. Returning a
     *         different event replaces the in-flight value seen by
     *         subsequent listeners.
     */
    public function __invoke(EventInterface $event): EventInterface;
}
