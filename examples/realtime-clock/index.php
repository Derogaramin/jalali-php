<?php

declare(strict_types=1);

/**
 * Real-time Jalali clock example.
 *
 * Renders a large clock face whose value is updated once per second
 * via AJAX polling against the same endpoint. Two display modes are
 * offered:
 *
 *   - Long form:  جمعه ۰۶ آذر ۱۴۰۵ — ۱۴:۳۰:۰۰
 *   - Compact:    ۱۴۰۵/۰۹/۰۶ ۱۴:۳۰:۰۰
 *
 * The endpoint also exposes a JSON shape so the page could be reused
 * by third-party consumers.
 */

require __DIR__ . '/../bootstrap.php';

use Jalali\Facade\Jalali;

// AJAX endpoint: ?action=tick returns the current Jalali time as JSON.
if (($_GET['action'] ?? '') === 'tick') {
    header('Content-Type: application/json; charset=utf-8');
    $now = time();
    $long = Jalali::format('l d F Y — H:i:s', $now, null, true);
    $compact = Jalali::format('Y/m/d H:i:s', $now, null, true);
    $weekday = Jalali::format('l', $now, null, false);
    $season = Jalali::format('f', $now, null, false);
    $animal = Jalali::format('q', $now, null, false);
    echo json_encode([
        'timestamp' => $now,
        'long' => $long,
        'compact' => $compact,
        'weekday' => $weekday,
        'season' => $season,
        'animal' => $animal,
    ], JSON_UNESCAPED_UNICODE);
    return;
}

require __DIR__ . '/../layout.php';
layout_start('ساعت زنده', 'realtime-clock');
?>

<p class="page-subtitle">نمایش لحظه‌ای زمان به افق شمسی با رقوم فارسی، به‌روزرسانی هر ثانیه از طریق AJAX.</p>

<section class="card">
  <h2>ساعت جلالی</h2>
  <div class="clock persian" id="clock-long">…</div>
  <div class="clock-small" id="clock-compact">…</div>
</section>

<section class="card">
  <h2>اطلاعات لحظه‌ای</h2>
  <div class="kv"><dt>روز هفته</dt><dd id="info-weekday">…</dd></div>
  <div class="kv"><dt>فصل</dt><dd id="info-season">…</dd></div>
  <div class="kv"><dt>حیوان سال</dt><dd id="info-animal">…</dd></div>
  <div class="kv"><dt>Unix timestamp</dt><dd id="info-ts" class="ascii">…</dd></div>
</section>

<section class="card">
  <h2>کنترل</h2>
  <button id="btn-pause" class="secondary">توقف/ادامه</button>
  <button id="btn-mode" class="secondary">تغییر قالب نمایش</button>
</section>

<script src="/assets/js/realtime.js"></script>
<?php
layout_end();
