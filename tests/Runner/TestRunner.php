<?php

declare(strict_types=1);

/**
 * Minimal test runner: discovers every `test*()` method on every
 * subclass of {@see TestCase} found in the `tests/Unit` directory,
 * executes them, and reports a summary.
 *
 * Usage:
 *   php tests/Runner/TestRunner.php
 *
 * Exit code is 0 when every test passes, 1 otherwise.
 */

namespace Jalali\Tests\Runner;

final class TestRunner
{
    /** @var list<TestResult> */
    private array $results = [];

    private int $passedCount = 0;

    private int $failedCount = 0;

    private int $totalAssertions = 0;

    /**
     * @param list<string> $testDirectories Directories to scan for test classes.
     */
    public function __construct(
        private readonly array $testDirectories = [],
    ) {
    }

    /**
     * Run every test class found in the configured directories.
     *
     * @return int Exit code (0 success, 1 failure).
     */
    public function run(): int
    {
        $classes = $this->discoverTestClasses();
        if (empty($classes)) {
            echo "No test classes found.\n";
            return 0;
        }

        foreach ($classes as $class) {
            $this->runClass($class);
        }
        $this->printSummary();
        return $this->failedCount === 0 ? 0 : 1;
    }

    /**
     * Walk the test directories, require every `*Test.php` file, and
     * collect the names of classes that extend {@see TestCase}.
     *
     * @return list<class-string<TestCase>>
     */
    private function discoverTestClasses(): array
    {
        $classes = [];
        foreach ($this->testDirectories as $dir) {
            if (!\is_dir($dir)) {
                continue;
            }
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            );
            foreach ($iterator as $file) {
                if (!$file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }
                $relative = \str_replace($dir . \DIRECTORY_SEPARATOR, '', $file->getPathname());
                $expectedClass = \str_replace([\DIRECTORY_SEPARATOR, '.php'], ['\\', ''], $relative);

                // Namespace the class under Jalali\Tests\Unit so the
                // autoloader can locate it.
                $fqcn = 'Jalali\\Tests\\Unit\\' . $expectedClass;
                if (!\class_exists($fqcn)) {
                    require_once $file->getPathname();
                }
                $candidates = [$fqcn, $expectedClass];
                foreach ($candidates as $candidate) {
                    if (\class_exists($candidate) && \is_subclass_of($candidate, TestCase::class) && !(new \ReflectionClass($candidate))->isAbstract()) {
                        $classes[] = $candidate;
                        break;
                    }
                }
            }
        }
        return \array_values(\array_unique($classes));
    }

    /**
     * @param class-string<TestCase> $class
     *
     * @return void
     */
    private function runClass(string $class): void
    {
        $reflection = new \ReflectionClass($class);
        echo \sprintf("\n%s\n", $reflection->getShortName());
        echo \str_repeat('-', \strlen($reflection->getShortName())) . "\n";

        $instance = $reflection->newInstance();
        foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
            if (!\str_starts_with($method->name, 'test')) {
                continue;
            }
            $this->runMethod($instance, $method->name);
        }
    }

    /**
     * @param TestCase $instance
     * @param string   $method
     *
     * @return void
     */
    private function runMethod(TestCase $instance, string $method): void
    {
        $start = \microtime(true);
        $instance->assertionCount = 0;
        try {
            $instance->setUp();
            $instance->$method();
            $instance->tearDown();
            $duration = \microtime(true) - $start;
            $result = new TestResult(
                testName: $instance::class . '::' . $method,
                passed: true,
                assertionCount: $instance->assertionCount,
                durationSeconds: $duration,
            );
            $this->results[] = $result;
            $this->passedCount++;
            $this->totalAssertions += $instance->assertionCount;
            echo \sprintf("  \033[32m✓\033[0m %s (%d assertions, %.2fs)\n", $method, $instance->assertionCount, $duration);
        } catch (AssertionException $e) {
            $instance->tearDown();
            $duration = \microtime(true) - $start;
            $result = new TestResult(
                testName: $instance::class . '::' . $method,
                passed: false,
                assertionCount: $instance->assertionCount,
                errorMessage: $e->getMessage(),
                errorFile: $e->callerFile(),
                errorLine: $e->callerLine(),
                durationSeconds: $duration,
            );
            $this->results[] = $result;
            $this->failedCount++;
            $this->totalAssertions += $instance->assertionCount;
            echo \sprintf("  \033[31m✗\033[0m %s (%d assertions, %.2fs)\n", $method, $instance->assertionCount, $duration);
            echo \sprintf("      %s:%d\n", $e->callerFile(), $e->callerLine());
            echo \sprintf("      %s\n", $e->getMessage());
        } catch (\Throwable $e) {
            $instance->tearDown();
            $duration = \microtime(true) - $start;
            $result = new TestResult(
                testName: $instance::class . '::' . $method,
                passed: false,
                assertionCount: $instance->assertionCount,
                errorMessage: $e->getMessage(),
                errorFile: $e->getFile(),
                errorLine: $e->getLine(),
                durationSeconds: $duration,
            );
            $this->results[] = $result;
            $this->failedCount++;
            $this->totalAssertions += $instance->assertionCount;
            echo \sprintf("  \033[31m✗\033[0m %s (%d assertions, %.2fs)\n", $method, $instance->assertionCount, $duration);
            echo \sprintf("      %s:%d\n", $e->getFile(), $e->getLine());
            echo \sprintf("      %s: %s\n", $e::class, $e->getMessage());
        }
    }

    /**
     * @return void
     */
    private function printSummary(): void
    {
        $total = $this->passedCount + $this->failedCount;
        echo \sprintf(
            "\n\033[1mSummary\033[0m: %d tests, %d passed, %d failed, %d assertions (%.2fs)\n",
            $total,
            $this->passedCount,
            $this->failedCount,
            $this->totalAssertions,
            \array_sum(\array_map(static fn (TestResult $r) => $r->durationSeconds, $this->results)),
        );
    }

    /**
     * @return list<TestResult>
     */
    public function results(): array
    {
        return $this->results;
    }
}
