<?php

declare(strict_types=1);

/**
 * Minimal PSR-4-style autoloader used by the Jalali library when
 * composer's vendor/autoload.php is not available.
 *
 * The loader maps the `Jalali\` namespace prefix to the `src/`
 * directory of the package. It performs no caching and no class-map
 * resolution: every `use` triggers a single filesystem lookup.
 *
 * The file is intended for source-checkout usage and for the bundled
 * CLI tool. Composer-managed installations should rely on the
 * generated vendor/autoload.php instead.
 */

\spl_autoload_register(static function (string $class): void {
    $prefix = 'Jalali\\';
    if (!\str_starts_with($class, $prefix)) {
        return;
    }
    $relative = \substr($class, \strlen($prefix));
    $file = __DIR__ . '/' . \str_replace('\\', '/', $relative) . '.php';
    if (\is_file($file)) {
        require $file;
    }
});
