<?php

declare(strict_types=1);

/**
 * Visual monthly calendar grid.
 *
 * Renders a 6-column table showing every day of the requested Jalali
 * month, with Saturday as the first column and Friday as the last.
 * The current day (when the displayed month matches today) is
 * highlighted. Navigation buttons move one month or one year at a
 * time in either direction.
 */

require __DIR__ . '/../bootstrap.php';

use Jalali\Calendar\JalaliMonth;
use Jalali\Calendar\LeapYearChecker;
use Jalali\Facade\Jalali;

// Resolve the requested year/month from the query string, defaulting
// to today's Jalali year/month.
$todayTs = \time();
$todayInfo = explode('/', Jalali::format('Y/n/j', $todayTs, null, false));

$reqY = isset($_GET['y']) ? (int)$_GET['y'] : (int)$todayInfo[0];
$reqM = isset($_GET['m']) ? (int)$_GET['m'] : (int)$todayInfo[1];

if ($reqM < 1) { $reqM = 1; }
if ($reqM > 12) { $reqM = 12; }
if ($reqY < 1) { $reqY = 1; }

// Find the weekday of the first day of the requested month.
$gregorianFirst = Jalali::toGregorian($reqY, $reqM, 1);
$firstTs = \mktime(0, 0, 0, $gregorianFirst->targetMonth, $gregorianFirst->targetDay, $gregorianFirst->targetYear);
$firstWday = (int)\date('w', $firstTs); // 0=Sun..6=Sat
$jalaliFirstWday = ($firstWday === 6) ? 0 : $firstWday + 1;

$daysInMonth = JalaliMonth::from($reqM)->daysInMonth($reqY);
$monthName = JalaliMonth::from($reqM)->fullName();
$isLeap = LeapYearChecker::isLeap($reqY);

// Build navigation links.
$prevMonthY = $reqM === 1 ? $reqY - 1 : $reqY;
$prevMonthM = $reqM === 1 ? 12 : $reqM - 1;
$nextMonthY = $reqM === 12 ? $reqY + 1 : $reqY;
$nextMonthM = $reqM === 12 ? 1 : $reqM + 1;
$prevYearY = $reqY - 1;
$nextYearY = $reqY + 1;
$todayY = (int)$todayInfo[0];
$todayM = (int)$todayInfo[1];
$todayD = (int)$todayInfo[2];

$nav = fn(string $label, int $y, int $m): string => \sprintf(
    '<a class="btn secondary" href="?y=%d&m=%d">%s</a>',
    $y, $m, \htmlspecialchars($label),
);

require __DIR__ . '/../layout.php';
layout_start('تقویم ماهانه', 'calendar');
?>

<p class="page-subtitle">نمای بصری کامل یک ماه شمسی با امکان پیمایش ماه به ماه و سال به سال.</p>

<section class="card">
  <h2><?= htmlspecialchars($monthName . ' ' . $reqY) ?> <?= $isLeap ? '(سال کبیسه)' : '' ?></h2>
  <div class="form-row" style="justify-content:space-between">
    <div class="form-row" style="gap:0.3rem">
      <?= $nav('≪ سال قبل', $prevYearY, $reqM) ?>
      <?= $nav('‹ ماه قبل', $prevMonthY, $prevMonthM) ?>
      <?= $nav('امروز', $todayY, $todayM) ?>
      <?= $nav('ماه بعد ›', $nextMonthY, $nextMonthM) ?>
      <?= $nav('سال بعد ≫', $nextYearY, $reqM) ?>
    </div>
    <form method="get" action="">
      <div class="form-row" style="gap:0.5rem">
        <input type="number" name="y" value="<?= htmlspecialchars((string)$reqY) ?>" style="width:6rem" min="1">
        <input type="number" name="m" value="<?= htmlspecialchars((string)$reqM) ?>" style="width:4rem" min="1" max="12">
        <button type="submit">برو</button>
      </div>
    </form>
  </div>

  <table class="cal">
    <thead>
      <tr>
        <th>شنبه</th>
        <th>یکشنبه</th>
        <th>دوشنبه</th>
        <th>سه‌شنبه</th>
        <th>چهارشنبه</th>
        <th>پنجشنبه</th>
        <th>جمعه</th>
      </tr>
    </thead>
    <tbody>
      <?php
      // Build cells: empty padding before day 1, then days, then padding.
      $cells = [];
      for ($i = 0; $i < $jalaliFirstWday; $i++) {
          $cells[] = null;
      }
      for ($day = 1; $day <= $daysInMonth; $day++) {
          $cells[] = $day;
      }
      while (count($cells) % 7 !== 0) {
          $cells[] = null;
      }
      $rows = array_chunk($cells, 7);
      foreach ($rows as $row):
      ?>
      <tr>
        <?php foreach ($row as $idx => $day):
          $isToday = ($day !== null && $reqY === $todayY && $reqM === $todayM && $day === $todayD);
          $isWeekend = $idx === 6; // Friday
          $cls = [];
          if ($day === null) { $cls[] = 'empty'; }
          if ($isToday) { $cls[] = 'today'; }
          if ($isWeekend && $day !== null && !$isToday) { $cls[] = 'weekend'; }
        ?>
        <td class="<?= htmlspecialchars(implode(' ', $cls)) ?>">
          <?php if ($day !== null): ?>
            <div><?= htmlspecialchars(Jalali::toPersianDigits((string)$day)) ?></div>
            <div class="text-dim" style="font-size:0.7rem">
              <?php
              $gregorianDay = Jalali::toGregorian($reqY, $reqM, $day);
              echo htmlspecialchars($gregorianDay->targetMonth . '/' . $gregorianDay->targetDay);
              ?>
            </div>
          <?php else: ?>
            —
          <?php endif; ?>
        </td>
        <?php endforeach; ?>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <div class="callout callout-info" style="margin-top:1rem">
    مجموع <?= htmlspecialchars(Jalali::toPersianDigits((string)$daysInMonth)) ?> روز.
    <?= $isLeap ? 'اسفند این سال ۳۰ روزه است.' : '' ?>
  </div>
</section>
<?php
layout_end();
