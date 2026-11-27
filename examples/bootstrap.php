<?php

declare(strict_types=1);

/**
 * Bootstrap for example pages.
 *
 * Loads the Jalali library's PSR-4 autoloader. Tries composer's
 * vendor/autoload.php first (when the package has been installed
 * through composer) and falls back to src/autoload.php when the
 * examples are run from a source checkout.
 */

(function (): void {
    $candidates = [
        __DIR__ . '/../vendor/autoload.php',
        __DIR__ . '/../src/autoload.php',
    ];
    foreach ($candidates as $path) {
        if (is_file($path)) {
            require $path;
            return;
        }
    }
    fwrite(STDERR, "Could not find Jalali autoloader. Run `composer install` or use src/autoload.php.\n");
    exit(1);
})();
