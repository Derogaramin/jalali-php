<?php

declare(strict_types=1);

/**
 * Contract for subscribers that declare their interest in a set of
 * events at registration time.
 *
 * A subscriber is a higher-level alternative to registering listeners
 * one by one: the dispatcher asks the subscriber for the list of
 * (event-name, callable, priority) tuples it wants to subscribe to,
 * then wires them up in a single call.
 */

namespace Jalali\Event;

interface SubscriberInterface
{
    /**
     * Return an associative array mapping event names (or fully-
     * qualified class names) to listener definitions. Each definition
     * is either:
     *
     *   - a callable,                                      (priority Normal)
     *   - an array [callable, ListenerPriority|int],      (explicit priority)
     *   - an array of either above (multiple listeners per event)
     *
     * @return array<string, callable|array{0:callable,1:ListenerPriority|int}|array<int,callable|array{0:callable,1:ListenerPriority|int}>>
     */
    public static function subscriptions(): array;
}
