<?php

declare(strict_types=1);

/**
 * Trait that implements a thread-unsafe singleton accessor.
 *
 * The trait keeps a per-class static instance cache and exposes a
 * `instance()` static method that creates the object on first call
 * and returns the cached value thereafter. It is intended for
 * services that legitimately need to be unique within a process,
 * such as the central event dispatcher.
 *
 * The trait is intentionally simple and does not prevent cloning
 * or serialization: callers that need stronger guarantees should
 * override `__clone()` and `__serialize()` themselves.
 *
 * @phpstan-consistent-constructor
 */

namespace Jalali\Traits;

trait SingletonTrait
{
    /** @var array<class-string, static> */
    private static array $instances = [];

    /**
     * Return the singleton instance, creating it on first call.
     *
     * @return static
     */
    public static function instance(): static
    {
        $class = static::class;
        return self::$instances[$class] ??= new static();
    }

    /**
     * Replace the cached instance with a new one. Intended for tests
     * that need to reset the singleton between scenarios.
     *
     * @param static|null $instance New instance, or null to clear.
     *
     * @return void
     */
    public static function setInstance(?self $instance): void
    {
        $class = static::class;
        if ($instance === null) {
            unset(self::$instances[$class]);
        } else {
            self::$instances[$class] = $instance;
        }
    }
}
