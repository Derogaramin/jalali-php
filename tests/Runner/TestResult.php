<?php

declare(strict_types=1);

/**
 * Aggregate result of running a single test method.
 *
 * The result captures the test's name, whether it passed, how many
 * assertions it made and, on failure, the error message alongside
 * the file/line of the offending assertion.
 */

namespace Jalali\Tests\Runner;

final readonly class TestResult
{
    public function __construct(
        public string $testName,
        public bool $passed,
        public int $assertionCount,
        public ?string $errorMessage = null,
        public ?string $errorFile = null,
        public ?int $errorLine = null,
        public float $durationSeconds = 0.0,
    ) {
    }
}
