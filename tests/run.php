<?php

declare(strict_types=1);

/**
 * Entry point for the Jalali test suite.
 *
 * Loads the bootstrap and runs the {@see TestRunner} over the Unit
 * directory. Exit code is 0 on success and 1 on failure.
 */

require __DIR__ . '/bootstrap.php';

$runner = new \Jalali\Tests\Runner\TestRunner([
    __DIR__ . '/Unit',
]);
exit($runner->run());
