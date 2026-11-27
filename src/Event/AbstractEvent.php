<?php

declare(strict_types=1);

/**
 * Base implementation of {@see EventInterface} providing the propagation
 * flag and a default `name()` derived from the class name.
 *
 * Concrete events extend this class to inherit the propagation
 * machinery and only need to declare their payload as readonly
 * properties.
 */

namespace Jalali\Event;

abstract class AbstractEvent implements EventInterface
{
    private bool $propagationStopped = false;

    /** {@inheritdoc} */
    public function name(): string
    {
        return static::class;
    }

    /** {@inheritdoc} */
    public function isPropagationStopped(): bool
    {
        return $this->propagationStopped;
    }

    /** {@inheritdoc} */
    public function stopPropagation(): void
    {
        $this->propagationStopped = true;
    }
}
