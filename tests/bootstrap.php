<?php

declare(strict_types=1);

/**
 * Test bootstrap.
 *
 * Loaded by the test runner before any test class is instantiated.
 * Registers the PSR-4 autoloader for both the `Jalali\` source
 * namespace and the `Jalali\Tests\` test namespace.
 */

(function (): void {
    $srcAutoload = __DIR__ . '/../src/autoload.php';
    if (\is_file($srcAutoload)) {
        require $srcAutoload;
    }

    \spl_autoload_register(static function (string $class): void {
        $prefix = 'Jalali\\Tests\\';
        if (!\str_starts_with($class, $prefix)) {
            return;
        }
        $relative = \substr($class, \strlen($prefix));
        $file = __DIR__ . '/' . \str_replace('\\', '/', $relative) . '.php';
        if (\is_file($file)) {
            require $file;
        }
    });
})();
