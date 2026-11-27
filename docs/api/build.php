<?php

declare(strict_types=1);

/**
 * Generates a single-file HTML API reference for the Jalali library
 * by reflecting over every public class, interface, trait and enum
 * in the Jalali\ namespace.
 *
 * Run with:  php docs/api/build.php > docs/api/index.html
 *
 * The generator intentionally avoids any third-party tool so the
 * package stays self-contained.
 */

require __DIR__ . '/../../src/autoload.php';

/**
 * @param \ReflectionClass $r
 *
 * @return string
 */
function kindLabel(\ReflectionClass $r): string
{
    return match (true) {
        $r->isInterface() => 'Interface',
        $r->isTrait()     => 'Trait',
        $r->isEnum()      => 'Backed Enum',
        $r->isAbstract()  => 'Abstract Class',
        default           => 'Class',
    };
}

/**
 * @param \ReflectionClass $r
 *
 * @return string
 */
function renderClassCard(\ReflectionClass $r): string
{
    $name = $r->getShortName();
    $fqcn = $r->getName();
    $kind = kindLabel($r);

    $docComment = $r->getDocComment() ?: '';
    $summary = extractSummary($docComment);

    $methodsHtml = '';
    foreach ($r->getMethods(\ReflectionMethod::IS_PUBLIC) as $m) {
        if (\str_starts_with($m->getName(), '__') && $m->getName() !== '__construct') {
            continue;
        }
        if ($m->getDeclaringClass()->getName() !== $r->getName()) {
            continue;
        }
        $methodsHtml .= renderMethod($m);
    }

    $enumCasesHtml = '';
    if ($r instanceof \ReflectionEnum) {
        foreach ($r->getCases() as $case) {
            $caseName = $case->getName();
            $caseValue = '';
            if ($case instanceof \ReflectionEnumBackedCase) {
                $caseValue = ' = ' . \var_export($case->getValue()->value, true);
            }
            $enumCasesHtml .= \sprintf(
                '<li><code>%s%s</code></li>',
                \htmlspecialchars($caseName),
                \htmlspecialchars($caseValue),
            );
        }
        $enumCasesHtml = $enumCasesHtml === '' ? '' : "<h4>Cases</h4><ul class=\"cases\">{$enumCasesHtml}</ul>";
    }

    return \sprintf(
        <<<HTML
<section class="class-card" id="%s">
  <header>
    <h3>%s <span class="kind kind-%s">%s</span></h3>
    <code class="fqcn">%s</code>
  </header>
  <p class="summary">%s</p>
  %s
  %s
</section>
HTML,
        \htmlspecialchars($fqcn),
        \htmlspecialchars($name),
        \strtolower(\str_replace(' ', '-', $kind)),
        $kind,
        \htmlspecialchars($fqcn),
        \htmlspecialchars($summary),
        $enumCasesHtml,
        $methodsHtml === '' ? '' : "<h4>Methods</h4><ul class=\"methods\">{$methodsHtml}</ul>",
    );
}

/**
 * @param \ReflectionMethod $m
 *
 * @return string
 */
function renderMethod(\ReflectionMethod $m): string
{
    $name = $m->getName();
    $params = [];
    foreach ($m->getParameters() as $p) {
        $type = $p->getType();
        $typeStr = $type ? \htmlspecialchars((string) $type) . ' ' : '';
        $default = $p->isDefaultValueAvailable()
            ? ' = ' . \htmlspecialchars(\var_export($p->getDefaultValue(), true))
            : '';
        $params[] = \sprintf('%s$%s%s', $typeStr, \htmlspecialchars($p->getName()), $default);
    }
    $returnType = $m->getReturnType();
    $returnStr = $returnType ? ': ' . \htmlspecialchars((string) $returnType) : '';

    return \sprintf(
        '<li><code>%s(%s)%s</code></li>',
        \htmlspecialchars($name),
        \implode(', ', $params),
        $returnStr,
    );
}

/**
 * @param string $docComment
 *
 * @return string
 */
function extractSummary(string $docComment): string
{
    if ($docComment === '') {
        return '';
    }
    $lines = \explode("\n", $docComment);
    $cleaned = [];
    foreach ($lines as $line) {
        $line = \trim($line, " \t/*");
        if ($line === '') {
            if (!empty($cleaned)) {
                break;
            }
            continue;
        }
        if (\str_starts_with($line, '@')) {
            break;
        }
        $cleaned[] = $line;
    }
    return \implode(' ', $cleaned);
}

// Collect all classes/interfaces/traits/enums in Jalali\ namespace.
$iterator = new \RecursiveIteratorIterator(
    new \RecursiveDirectoryIterator(__DIR__ . '/../../src', \FilesystemIterator::SKIP_DOTS),
);
$classes = [];
foreach ($iterator as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php') {
        continue;
    }
    if ($file->getFilename() === 'autoload.php') {
        continue;
    }
    $relative = \str_replace(__DIR__ . '/../../src/', '', $file->getPathname());
    $relative = \str_replace(\DIRECTORY_SEPARATOR, '\\', $relative);
    $fqcn = 'Jalali\\' . \str_replace('.php', '', $relative);
    if (!\class_exists($fqcn) && !\interface_exists($fqcn) && !\trait_exists($fqcn)) {
        continue;
    }
    if (\enum_exists($fqcn)) {
        $classes[] = $fqcn;
        continue;
    }
    $classes[] = $fqcn;
}

$classes = \array_unique($classes);
\sort($classes);

// Group by namespace leaf.
$grouped = [];
foreach ($classes as $fqcn) {
    $parts = \explode('\\', $fqcn);
    $group = $parts[1] ?? 'Root';
    $grouped[$group][] = $fqcn;
}
\uksort($grouped, static fn (string $a, string $b) => $a <=> $b);

$groupsHtml = '';
foreach ($grouped as $groupName => $classNames) {
    $cardsHtml = '';
    foreach ($classNames as $fqcn) {
        $r = new \ReflectionClass($fqcn);
        $cardsHtml .= renderClassCard($r);
    }
    $groupsHtml .= \sprintf(
        <<<HTML
<section class="group" id="group-%s">
  <h2>%s</h2>
  %s
</section>
HTML,
        \htmlspecialchars(\strtolower($groupName)),
        \htmlspecialchars(ucfirst($groupName)),
        $cardsHtml,
    );
}

$navHtml = '';
foreach (\array_keys($grouped) as $groupName) {
    $navHtml .= \sprintf(
        '<li><a href="#group-%s">%s</a></li>',
        \htmlspecialchars(\strtolower($groupName)),
        \htmlspecialchars(ucfirst($groupName)),
    );
}

$totalClasses = \count($classes);
$totalMethods = 0;
$totalCases = 0;
foreach ($classes as $fqcn) {
    $r = new \ReflectionClass($fqcn);
    if ($r instanceof \ReflectionEnum) {
        $totalCases += \count($r->getCases());
    }
    foreach ($r->getMethods(\ReflectionMethod::IS_PUBLIC) as $m) {
        if ($m->getDeclaringClass()->getName() === $fqcn) {
            $totalMethods++;
        }
    }
}

$html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Jalali — API Reference</title>
<style>
:root {
  --bg: #fafafa;
  --fg: #1a1a1a;
  --accent: #007a5a;
  --code-bg: #f3f3f3;
  --border: #e0e0e0;
}
* { box-sizing: border-box; }
body {
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
  margin: 0;
  background: var(--bg);
  color: var(--fg);
  line-height: 1.6;
}
header.top {
  background: var(--accent);
  color: white;
  padding: 2rem;
}
header.top h1 { margin: 0; font-size: 1.8rem; }
header.top p { margin: 0.5rem 0 0; opacity: 0.9; }
.container {
  display: grid;
  grid-template-columns: 220px 1fr;
  gap: 2rem;
  max-width: 1200px;
  margin: 0 auto;
  padding: 2rem;
}
nav.side ul { list-style: none; padding: 0; }
nav.side a {
  display: block;
  padding: 0.4rem 0.6rem;
  text-decoration: none;
  color: var(--fg);
  border-radius: 4px;
}
nav.side a:hover { background: var(--code-bg); }
.group { margin-bottom: 3rem; }
.group > h2 {
  border-bottom: 2px solid var(--accent);
  padding-bottom: 0.3rem;
  font-size: 1.4rem;
}
.class-card {
  background: white;
  border: 1px solid var(--border);
  border-radius: 6px;
  padding: 1rem 1.5rem;
  margin-bottom: 1rem;
}
.class-card header h3 {
  margin: 0;
  font-size: 1.1rem;
  display: inline;
}
.class-card .fqcn {
  display: block;
  font-family: 'SF Mono', Consolas, monospace;
  font-size: 0.85rem;
  color: #666;
  margin-top: 0.2rem;
}
.kind {
  font-size: 0.7rem;
  padding: 0.1rem 0.4rem;
  border-radius: 3px;
  margin-left: 0.5rem;
  font-weight: normal;
  vertical-align: middle;
}
.kind-class, .kind-abstract-class { background: #e3f2fd; color: #1565c0; }
.kind-interface { background: #fff3e0; color: #e65100; }
.kind-trait { background: #f3e5f5; color: #6a1b9a; }
.kind-backed-enum { background: #e8f5e9; color: #2e7d32; }
.summary {
  font-size: 0.9rem;
  color: #555;
  margin: 0.5rem 0;
}
.methods, .cases {
  list-style: none;
  padding: 0;
  margin: 0.5rem 0;
}
.methods li, .cases li {
  padding: 0.3rem 0;
  border-bottom: 1px dashed var(--border);
  font-family: 'SF Mono', Consolas, monospace;
  font-size: 0.85rem;
}
.methods h4, .cases h4 {
  margin: 1rem 0 0.3rem 0;
  font-size: 0.95rem;
  color: var(--accent);
}
footer.bottom {
  text-align: center;
  padding: 2rem;
  color: #888;
  font-size: 0.85rem;
}
</style>
</head>
<body>
<header class="top">
  <h1>Jalali — API Reference</h1>
  <p>{$totalClasses} classes / interfaces / traits / enums · {$totalMethods} public methods · {$totalCases} enum cases · PHP 8.4 · zero dependencies</p>
</header>
<div class="container">
  <nav class="side">
    <ul>{$navHtml}</ul>
  </nav>
  <main>
{$groupsHtml}
  </main>
</div>
<footer class="bottom">
  Generated from source · MIT License
</footer>
</body>
</html>
HTML;

echo $html;
