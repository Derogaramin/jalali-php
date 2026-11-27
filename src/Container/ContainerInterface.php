<?php

declare(strict_types=1);

/**
 * Minimal dependency-injection container contract.
 *
 * The interface exposes only the operations the Jalali library needs
 * internally: register a service factory, resolve a service by its
 * identifier, and check whether an identifier is known. The
 * implementation does not support auto-wiring, reflection-based
 * resolution or tagged services — it intentionally stays below the
 * complexity of a full DI container so the package remains self-
 * contained.
 */

namespace Jalali\Container;

interface ContainerInterface
{
    /**
     * Register a service factory under the given identifier.
     *
     * @param string   $id      Identifier of the service.
     * @param callable $factory Factory receiving the container and
     *                          returning the service instance.
     *
     * @return void
     */
    public function set(string $id, callable $factory): void;

    /**
     * Register a pre-built service instance under the given identifier.
     *
     * @param string $id      Identifier of the service.
     * @param mixed  $instance Service instance to store as-is.
     *
     * @return void
     */
    public function instance(string $id, mixed $instance): void;

    /**
     * Resolve a service by identifier.
     *
     * @param string $id Identifier of the service.
     *
     * @return mixed
     *
     * @throws \Jalali\Exception\JalaliException When the identifier is unknown.
     */
    public function get(string $id): mixed;

    /**
     * Whether the container knows about the given identifier.
     *
     * @param string $id Identifier to check.
     *
     * @return bool
     */
    public function has(string $id): bool;
}
