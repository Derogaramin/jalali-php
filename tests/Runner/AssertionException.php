<?php

declare(strict_types=1);

/**
 * Assertion failure raised by {@see TestCase} when an `assert*`
 * method detects an unexpected value.
 *
 * The exception carries the file and line of the failing assertion
 * so the runner can render a useful failure trace.
 */

namespace Jalali\Tests\Runner;

final class AssertionException extends \RuntimeException
{
    private string $callerFile;

    private int $callerLine;
    /**
     * Build a new AssertionException pointing at the caller's frame.
     *
     * @param string $message
     * @param string $file
     * @param int    $line
     */
    public function __construct(string $message, string $file, int $line)
    {
        parent::__construct($message);
        // Store our own copy under non-conflicting property names.
        $this->callerFile = $file;
        $this->callerLine = $line;
    }

    /**
     * @return string
     */
    public function callerFile(): string
    {
        return $this->callerFile;
    }

    /**
     * @return int
     */
    public function callerLine(): int
    {
        return $this->callerLine;
    }
}
