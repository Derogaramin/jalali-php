<?php

declare(strict_types=1);

/**
 * Built-in PHP server router for the Jalali examples.
 *
 * Usage:
 *   php -S localhost:8080 -t examples examples/router.php
 *
 * The router maps every path under /<example>/ to the corresponding
 * index.php inside examples/<example>/, and serves static assets
 * from examples/assets/ verbatim. Unknown paths fall back to the
 * landing page.
 */

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$uri = ltrim($uri, '/');

// Static asset passthrough: let PHP's built-in server handle
// files that already exist on disk under examples/.
$assetPath = __DIR__ . '/' . $uri;
if ($uri !== '' && is_file($assetPath)) {
    return false; // tell PHP's server to serve the file directly
}

// Root → landing page.
if ($uri === '' || $uri === '/' || $uri === 'index.php') {
    require __DIR__ . '/index.php';
    return true;
}

// Map /<example>/ or /<example> to examples/<example>/index.php.
$segments = explode('/', $uri);
$example = $segments[0] ?? '';
if ($example !== '' && is_dir(__DIR__ . '/' . $example)) {
    $target = __DIR__ . '/' . $example . '/index.php';
    if (is_file($target)) {
        require $target;
        return true;
    }
}

// 404 fallback.
http_response_code(404);
echo "404 Not Found";
return true;
