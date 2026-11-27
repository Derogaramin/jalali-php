<?php

declare(strict_types=1);

/**
 * Bootstrap for example pages.
 *
 * Loads the Jalali library's PSR-4 autoloader. Tries composer's
 * vendor/autoload.php first (when the package has been installed
 * through composer) and falls back to src/autoload.php when the
 * examples are run from a source checkout.
 *
 * Also sets the default PHP timezone to Asia/Tehran (UTC+03:30) so
 * every example displays wall-clock time in the Iranian standard
 * timezone regardless of the host's php.ini configuration.
 */

(function (): void {
    // Default to Tehran time for all examples. Iran abolished DST in
    // 2022, so Asia/Tehran is a fixed UTC+03:30 year-round.
    \date_default_timezone_set('Asia/Tehran');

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
