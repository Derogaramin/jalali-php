<?php

declare(strict_types=1);

/**
 * Lightweight test-case base class.
 *
 * The class mimics a tiny subset of PHPUnit's API: subclasses declare
 * methods named `test*()` and the runner invokes them, recording
 * pass/fail counts. Assertions throw {@see AssertionException} on
 * mismatch, which the runner catches and reports.
 *
 * The class is intentionally small and dependency-free: it provides
 * exactly the assertions used by the Jalali test suite. Adding more
 * assertion flavours is a matter of declaring another method here.
 */

namespace Jalali\Tests\Runner;

abstract class TestCase
{
    /** Number of assertions made in the current test method. */
    public int $assertionCount = 0;

    /**
     * Hook executed before each test method. Override to set up
     * fixtures.
     *
     * @return void
     */
    public function setUp(): void
    {
    }

    /**
     * Hook executed after each test method. Override to tear down
     * fixtures.
     *
     * @return void
     */
    public function tearDown(): void
    {
    }

    /**
     * @return int
     */
    public function assertionCount(): int
    {
        return $this->assertionCount;
    }

    /**
     * @param mixed  $expected
     * @param mixed  $actual
     * @param string $message
     *
     * @return void
     *
     * @throws AssertionException
     */
    public function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        $this->assertionCount++;
        if ($expected !== $actual) {
            throw $this->fail(\sprintf(
                'assertSame failed: expected %s, got %s%s',
                $this->dump($expected),
                $this->dump($actual),
                $message === '' ? '' : " ($message)",
            ));
        }
    }

    /**
     * @param mixed  $expected
     * @param mixed  $actual
     * @param string $message
     *
     * @return void
     *
     * @throws AssertionException
     */
    public function assertEquals(mixed $expected, mixed $actual, string $message = ''): void
    {
        $this->assertionCount++;
        if ($expected != $actual) {
            throw $this->fail(\sprintf(
                'assertEquals failed: expected %s, got %s%s',
                $this->dump($expected),
                $this->dump($actual),
                $message === '' ? '' : " ($message)",
            ));
        }
    }

    /**
     * @param bool   $condition
     * @param string $message
     *
     * @return void
     *
     * @throws AssertionException
     */
    public function assertTrue(mixed $condition, string $message = ''): void
    {
        $this->assertionCount++;
        if ($condition !== true) {
            throw $this->fail(\sprintf(
                'assertTrue failed: got %s%s',
                $this->dump($condition),
                $message === '' ? '' : " ($message)",
            ));
        }
    }

    /**
     * @param bool   $condition
     * @param string $message
     *
     * @return void
     *
     * @throws AssertionException
     */
    public function assertFalse(mixed $condition, string $message = ''): void
    {
        $this->assertionCount++;
        if ($condition !== false) {
            throw $this->fail(\sprintf(
                'assertFalse failed: got %s%s',
                $this->dump($condition),
                $message === '' ? '' : " ($message)",
            ));
        }
    }

    /**
     * @param mixed  $value
     * @param string $message
     *
     * @return void
     *
     * @throws AssertionException
     */
    public function assertNull(mixed $value, string $message = ''): void
    {
        $this->assertionCount++;
        if ($value !== null) {
            throw $this->fail(\sprintf(
                'assertNull failed: got %s%s',
                $this->dump($value),
                $message === '' ? '' : " ($message)",
            ));
        }
    }

    /**
     * @param mixed  $value
     * @param string $message
     *
     * @return void
     *
     * @throws AssertionException
     */
    public function assertNotNull(mixed $value, string $message = ''): void
    {
        $this->assertionCount++;
        if ($value === null) {
            throw $this->fail(\sprintf(
                'assertNotNull failed: value is null%s',
                $message === '' ? '' : " ($message)",
            ));
        }
    }

    /**
     * @param mixed                   $needle
     * @param array<array-key, mixed> $haystack
     * @param string                  $message
     *
     * @return void
     *
     * @throws AssertionException
     */
    public function assertContains(mixed $needle, array $haystack, string $message = ''): void
    {
        $this->assertionCount++;
        if (!\in_array($needle, $haystack, true)) {
            throw $this->fail(\sprintf(
                'assertContains failed: %s not in %s%s',
                $this->dump($needle),
                $this->dump($haystack),
                $message === '' ? '' : " ($message)",
            ));
        }
    }

    /**
     * @param class-string $expected
     * @param mixed        $value
     * @param string       $message
     *
     * @return void
     *
     * @throws AssertionException
     */
    public function assertInstanceOf(string $expected, mixed $value, string $message = ''): void
    {
        $this->assertionCount++;
        if (!($value instanceof $expected)) {
            throw $this->fail(\sprintf(
                'assertInstanceOf failed: expected %s, got %s%s',
                $expected,
                $this->dump($value),
                $message === '' ? '' : " ($message)",
            ));
        }
    }

    /**
     * @param string $expectedRegex
     * @param string $actual
     * @param string $message
     *
     * @return void
     *
     * @throws AssertionException
     */
    public function assertMatchesRegularExpression(string $expectedRegex, string $actual, string $message = ''): void
    {
        $this->assertionCount++;
        if (!\preg_match($expectedRegex, $actual)) {
            throw $this->fail(\sprintf(
                'assertMatchesRegularExpression failed: %s does not match %s%s',
                $this->dump($actual),
                $expectedRegex,
                $message === '' ? '' : " ($message)",
            ));
        }
    }

    /**
     * Expect a throwable of the given type while executing the
     * supplied callback.
     *
     * @param class-string<\Throwable> $expected
     * @param callable                 $callback
     * @param string                   $message
     *
     * @return void
     *
     * @throws AssertionException
     */
    public function assertThrows(string $expected, callable $callback, string $message = ''): void
    {
        $this->assertionCount++;
        try {
            $callback();
        } catch (\Throwable $e) {
            if ($e instanceof $expected) {
                return;
            }
            throw $this->fail(\sprintf(
                'assertThrows failed: expected %s, got %s%s',
                $expected,
                $e::class,
                $message === '' ? '' : " ($message)",
            ));
        }
        throw $this->fail(\sprintf(
            'assertThrows failed: no exception thrown, expected %s%s',
            $expected,
            $message === '' ? '' : " ($message)",
        ));
    }

    /**
     * Build a new AssertionException pointing at the caller's frame.
     *
     * @param string $message
     *
     * @return AssertionException
     */
    private function fail(string $message): AssertionException
    {
        $trace = \debug_backtrace(\DEBUG_BACKTRACE_IGNORE_ARGS, 3);
        // 0 = fail() itself, 1 = assert*() method, 2 = test method
        $frame = $trace[2] ?? $trace[1] ?? $trace[0];
        return new AssertionException($message, $frame['file'] ?? 'unknown', $frame['line'] ?? 0);
    }

    /**
     * Render a value for human consumption in failure messages.
     *
     * @param mixed $value
     *
     * @return string
     */
    private function dump(mixed $value): string
    {
        if (\is_scalar($value) || $value === null) {
            return \var_export($value, true);
        }
        if (\is_object($value)) {
            return $value::class . ' instance';
        }
        if (\is_array($value)) {
            return 'array(' . \count($value) . ')';
        }
        return \gettype($value);
    }
}
