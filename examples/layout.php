<?php

declare(strict_types=1);

/**
 * Shared layout helpers used by every example page.
 *
 * The helpers wrap the page chrome (head, header, footer) so each
 * example only has to focus on its own content. The design system
 * is intentionally minimal: a dark slate background, Persian-green
 * accents, gold for highlights and a fully RTL-aware grid.
 */

/**
 * Render the opening HTML skeleton up to the main content area.
 *
 * @param string $title       Page title.
 * @param string $activePage  Identifier of the active nav item.
 *
 * @return void
 */
function layout_start(string $title, string $activePage = ''): void
{
    $css = '';
    require_once __DIR__ . '/nav.php';
    $navHtml = build_nav($activePage);
    $titleHtml = \htmlspecialchars($title);
    echo <<<HTML
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$titleHtml} — Jalali Examples</title>
<link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body>
<header class="site-header">
  <div class="brand">
    <a href="/">Jalali</a>
    <span class="brand-sub">examples</span>
  </div>
  <nav class="site-nav">{$navHtml}</nav>
</header>
<main class="page">
  <h1 class="page-title">{$titleHtml}</h1>
HTML;
}

/**
 * Render the closing HTML skeleton.
 *
 * @return void
 */
function layout_end(): void
{
    echo <<<HTML
</main>
<footer class="site-footer">
  <p>Jalali library examples · <a href="https://github.com/Derogaramin/jalali-php">source</a></p>
</footer>
</body>
</html>
HTML;
}

/**
 * Render a definition-list style key/value pair.
 *
 * @param string $label
 * @param string $value
 *
 * @return string
 */
function kv(string $label, string $value): string
{
    return \sprintf(
        '<div class="kv"><dt>%s</dt><dd>%s</dd></div>',
        \htmlspecialchars($label),
        \htmlspecialchars($value),
    );
}

/**
 * Render a callout block.
 *
 * @param string $text
 * @param string $level One of: info, success, warning, error.
 *
 * @return string
 */
function callout(string $text, string $level = 'info'): string
{
    return \sprintf(
        '<div class="callout callout-%s">%s</div>',
        \htmlspecialchars($level),
        \htmlspecialchars($text),
    );
}
