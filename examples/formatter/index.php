<?php

declare(strict_types=1);

/**
 * Format string playground.
 *
 * Lets the visitor experiment with every single-character format
 * token accepted by the Jalali formatter. The page shows a clickable
 * grid of tokens, a text input where the format string is composed,
 * and the rendered output in both ASCII and Persian-digit styles.
 */

require __DIR__ . '/../bootstrap.php';

use Jalali\Formatter\FormatToken;
use Jalali\Facade\Jalali;

$format = $_POST['format'] ?? 'l d F Y — H:i:s';
$usePersian = ($_POST['persian'] ?? '1') === '1';

// Use a fixed reference timestamp so the output stays deterministic
// across page reloads. 2024-08-05 14:30:00 UTC = 1403/05/15 18:00 IRST.
\date_default_timezone_set('UTC');
$timestamp = \mktime(14, 30, 0, 8, 5, 2024);

$output = '';
$error = null;
try {
    $output = Jalali::format($format, $timestamp, 'Asia/Tehran', $usePersian);
} catch (\Throwable $e) {
    $error = $e->getMessage();
}

// Build the tokens reference grid.
$tokenDocs = [
    'd' => 'روز با صفر',
    'j' => 'روز بدون صفر',
    'D' => 'روز هفته کوتاه',
    'l' => 'روز هفته کامل',
    'N' => 'ISO روز هفته (۱-۷)',
    'w' => 'روز هفته (۰-۶)',
    'z' => 'روز سال (از ۰)',
    'S' => 'پسوند «ام»',
    't' => 'روزهای ماه',
    'K' => 'درصد سال گذشته',
    'k' => 'درصد سال باقی',
    'Q' => 'روزهای باقی‌مانده',
    'm' => 'ماه با صفر',
    'n' => 'ماه بدون صفر',
    'F' => 'نام کامل ماه',
    'M' => 'نام کوتاه ماه',
    'p' => 'برج ماه',
    'b' => 'شماره فصل',
    'f' => 'نام فصل',
    'Y' => 'سال چهار رقمی',
    'y' => 'سال دو رقمی',
    'C' => 'قرن',
    'L' => 'پرچم کبیسه',
    'o' => 'سال ISO',
    'V' => 'سال به حروف',
    'v' => 'سال دو رقمی به حروف',
    'q' => 'حیوان سال',
    'H' => 'ساعت ۲۴',
    'i' => 'دقیقه',
    's' => 'ثانیه',
    'a' => 'ق.ظ/ب.ظ',
    'A' => 'قبل/بعد از ظهر',
    'U' => 'Unix timestamp',
    'W' => 'هفته سال',
    'O' => 'اختلاف زمانی',
    'P' => 'اختصار منطقه',
    'c' => 'مرکب ISO',
    'r' => 'مرکب RFC',
];

require __DIR__ . '/../layout.php';
layout_start('قالب‌بندی', 'formatter');
?>

<p class="page-subtitle">آزمایش قالب‌های تک‌کاراکتری با مرجع کامل توکن‌ها. timestamp مرجع: ۱۴۰۳/۰۵/۱۵ ۱۸:۰۰:۰۰ (Asia/Tehran).</p>

<section class="card">
  <h2>قالب خودت را بساز</h2>
  <form method="post" action="">
    <div class="form-row">
      <div class="form-field" style="flex:1; min-width:18rem">
        <label>قالب</label>
        <input type="text" name="format" value="<?= htmlspecialchars($format) ?>" dir="ltr" autocomplete="off">
      </div>
      <div class="form-field">
        <label>&nbsp;</label>
        <label style="display:flex;align-items:center;gap:0.4rem;cursor:pointer">
          <input type="checkbox" name="persian" value="1" <?= $usePersian ? 'checked' : '' ?>>
          <span>رقوم فارسی</span>
        </label>
      </div>
      <div class="form-field">
        <button type="submit">رندر کن</button>
      </div>
    </div>
  </form>
</section>

<?php if ($error !== null): ?>
  <div class="callout callout-error">خطا: <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<section class="card">
  <h2>خروجی</h2>
  <div class="output persian"><?= htmlspecialchars($output) ?></div>
</section>

<section class="card">
  <h2>توکن‌های موجود</h2>
  <p class="page-subtitle" style="margin-top:0">روی هر توکن کلیک کن تا به انتهای قالب اضافه شود.</p>
  <div class="tokens-grid">
    <?php foreach ($tokenDocs as $tok => $desc): ?>
      <div class="tok" data-token="<?= htmlspecialchars($tok) ?>">
        <code><?= htmlspecialchars($tok) ?></code>
        <div class="desc"><?= htmlspecialchars($desc) ?></div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="card">
  <h2>قالب‌های پیش‌فرض</h2>
  <div class="grid grid-3">
    <button class="btn secondary preset" data-preset="Y/m/d">Y/m/d</button>
    <button class="btn secondary preset" data-preset="l d F Y">l d F Y</button>
    <button class="btn secondary preset" data-preset="H:i:s">H:i:s</button>
    <button class="btn secondary preset" data-preset="c">c (ISO مرکب)</button>
    <button class="btn secondary preset" data-preset="r">r (RFC مرکب)</button>
    <button class="btn secondary preset" data-preset="V">V (سال به حروف)</button>
    <button class="btn secondary preset" data-preset="q - V">q - V</button>
    <button class="btn secondary preset" data-preset="z از t روز">z از t روز</button>
    <button class="btn secondary preset" data-preset="W">W (هفته سال)</button>
  </div>
</section>

<script>
  // Click-to-append behaviour for tokens.
  document.querySelectorAll('.tokens-grid .tok').forEach(function (el) {
    el.addEventListener('click', function () {
      var input = document.querySelector('input[name="format"]');
      input.value += el.dataset.token;
      input.focus();
    });
  });
  // Preset buttons replace the format.
  document.querySelectorAll('.preset').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelector('input[name="format"]').value = btn.dataset.preset;
    });
  });
</script>
<?php
layout_end();
