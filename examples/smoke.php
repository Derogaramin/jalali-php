<?php

declare(strict_types=1);

/**
 * End-to-end smoke test for the Jalali examples.
 *
 * Spawns PHP's built-in server, walks every example URL, asserts that
 * the response is 200 OK and contains expected substrings, and prints
 * a colored report. Exit code is 0 on success and 1 on failure.
 *
 * Usage: php examples/smoke.php
 */

// Pick a random port to reduce the chance of collisions with stale servers.
$port = random_int(9000, 9999);
$host = '127.0.0.1';
$root = __DIR__;

// Spawn the server.
$cmd = sprintf('%s -S %s:%d -t %s %s/router.php',
    escapeshellarg(PHP_BINARY),
    $host,
    $port,
    escapeshellarg($root),
    escapeshellarg($root),
);
$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
];
$proc = proc_open($cmd, $descriptors, $pipes, $root);
if (!is_resource($proc)) {
    fwrite(STDERR, "Failed to start PHP server.\n");
    exit(1);
}
stream_set_blocking($pipes[1], false);
stream_set_blocking($pipes[2], false);

// Give the server a moment to start.
usleep(800000);

// Read any startup output from the server's stderr.
$startupErr = '';
while ($chunk = fread($pipes[2], 4096)) {
    $startupErr .= $chunk;
    if (strlen($startupErr) > 2000) break;
}
if ($startupErr !== '') {
    fwrite(STDERR, "Server startup log:\n" . $startupErr . "\n");
}

function http_get(string $url): array
{
    $ctx = stream_context_create([
        'http' => [
            'method'        => 'GET',
            'timeout'       => 3,
            'ignore_errors' => true,
        ],
    ]);
    // $http_response_header is a local-only superglobal populated by
    // file_get_contents(); we capture it directly inside the function.
    $responseHeaders = [];
    // Try a few times in case the server is still warming up.
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $body = @file_get_contents($url, false, $ctx);
        // Capture the local $http_response_header before any other call.
        $responseHeaders = $http_response_header ?? [];
        if ($body !== false) {
            $statusLine = $responseHeaders[0] ?? 'HTTP/1.0 0 Unknown';
            if (preg_match('/\s(\d{3})\s/', $statusLine, $m)) {
                return [(int)$m[1], $body];
            }
            return [0, $body];
        }
        usleep(300000);
    }
    return [0, ''];
}

$base = "http://{$host}:{$port}";

$cases = [
    ['/',                  200, 'Jalali Examples'],
    ['/realtime-clock/',   200, 'ساعت زنده'],
    ['/realtime-clock/?action=tick', 200, '"timestamp"'],
    ['/converter/',        200, 'تبدیل تاریخ'],
    ['/formatter/',        200, 'قالب‌بندی'],
    ['/validator/',        200, 'اعتبارسنجی'],
    ['/calendar/',         200, 'تقویم ماهانه'],
    ['/wordifier/',        200, 'عدد به حروف'],
    ['/events/',           200, 'رویدادها'],
    ['/events/?action=trigger', 200, '"entries"'],
    ['/assets/css/styles.css', 200, '--accent'],
    ['/assets/js/realtime.js', 200, 'Real-time'],
    ['/assets/js/events.js',   200, 'Event log'],
    ['/nonexistent/',      404, '404'],
];

$passed = 0;
$failed = 0;

echo "Jalali Examples — E2E smoke test\n";
echo str_repeat('=', 60) . "\n";

foreach ($cases as [$path, $expectedStatus, $expectedSubstring]) {
    [$status, $body] = http_get($base . $path);
    $hasSubstring = $expectedSubstring === '' || str_contains($body, $expectedSubstring);
    $ok = $status === $expectedStatus && $hasSubstring;
    $color = $ok ? "\033[32m" : "\033[31m";
    $reset = "\033[0m";
    $mark = $ok ? '✓' : '✗';
    $detail = sprintf('status=%d (expected %d)', $status, $expectedStatus);
    if (!$hasSubstring) {
        $detail .= sprintf(', missing substring %s', var_export($expectedSubstring, true));
    }
    echo sprintf("%s %s %s%s  %s\n", $color, $mark, $reset, str_pad($path, 36), $detail);
    if ($ok) { $passed++; } else { $failed++; }
}

echo str_repeat('=', 60) . "\n";
echo sprintf("Summary: %d passed, %d failed, %d total\n", $passed, $failed, count($cases));

// Stop the server.
proc_terminate($proc);
proc_close($proc);

exit($failed === 0 ? 0 : 1);
