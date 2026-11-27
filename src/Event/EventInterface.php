<?php

declare(strict_types=1);

/**
 * Marker interface for every event dispatched through the Jalali event
 * dispatcher.
 *
 * Implementations are encouraged to be immutable value objects that
 * carry the data relevant to the operation they describe (for example,
 * the source and target triplets of a calendar conversion). The
 * interface deliberately declares no methods so events remain pure
 * data carriers.
 */

namespace Jalali\Event;

interface EventInterface
{
    /**
     * Logical name of the event, used for subscriber routing and
     * debugging. Implementations typically return the fully-qualified
     * class name.
     *
     * @return string
     */
    public function name(): string;

    /**
     * Whether propagation of the event should stop. Returning true
     * causes the dispatcher to skip any remaining listeners for the
     * current event.
     *
     * @return bool
     */
    public function isPropagationStopped(): bool;

    /**
     * Mark the event as fully handled so no further listeners are
     * invoked.
     *
     * @return void
     */
    public function stopPropagation(): void;
}
