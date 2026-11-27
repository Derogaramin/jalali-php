<?php

declare(strict_types=1);

/**
 * Default implementation of {@see ContainerInterface}.
 *
 * The container stores services in two buckets:
 *
 *   - `instances`: pre-built objects that are returned verbatim;
 *   - `factories`: callables that produce the service on first
 *     resolution, with the result cached so subsequent calls return
 *     the same instance (singleton behaviour).
 *
 * The class is intentionally tiny: ~80 lines including the docblocks.
 * It does not support aliases, decorators, parameter overrides or
 * auto-wiring. If callers need that, they should wire the Jalali
 * services into a richer container (PSR-11 compatible) themselves.
 */

namespace Jalali\Container;

use Jalali\Exception\JalaliException;

final class ServiceContainer implements ContainerInterface
{
    /** @var array<string, callable> */
    private array $factories = [];

    /** @var array<string, mixed> */
    private array $instances = [];

    /** @var array<string, bool> */
    private array $resolved = [];

    /** {@inheritdoc} */
    public function set(string $id, callable $factory): void
    {
        $this->factories[$id] = $factory;
        unset($this->instances[$id], $this->resolved[$id]);
    }

    /** {@inheritdoc} */
    public function instance(string $id, mixed $instance): void
    {
        $this->instances[$id] = $instance;
        $this->resolved[$id] = true;
        unset($this->factories[$id]);
    }

    /** {@inheritdoc} */
    public function get(string $id): mixed
    {
        if (isset($this->instances[$id]) || \array_key_exists($id, $this->instances)) {
            return $this->instances[$id];
        }
        if (!isset($this->factories[$id])) {
            throw JalaliException::format('Unknown service identifier: %s', $id);
        }
        $instance = ($this->factories[$id])($this);
        $this->instances[$id] = $instance;
        $this->resolved[$id] = true;
        return $instance;
    }

    /** {@inheritdoc} */
    public function has(string $id): bool
    {
        return isset($this->factories[$id]) || \array_key_exists($id, $this->instances);
    }

    /**
     * Return the list of identifiers known to the container. Useful
     * for debugging and for `dump()` style helpers.
     *
     * @return list<string>
     */
    public function ids(): array
    {
        return \array_unique(\array_merge(\array_keys($this->factories), \array_keys($this->instances)));
    }
}
