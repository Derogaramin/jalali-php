<?php

declare(strict_types=1);

/**
 * Date validator example.
 *
 * Lets the visitor enter a Jalali date and shows the validation
 * result together with the typed reason for invalidity, the maximum
 * allowed day when the failure is an overflow and the next/previous
 * valid day for quick recovery.
 */

require __DIR__ . '/../bootstrap.php';

use Jalali\Facade\Jalali;
use Jalali\Validator\InvalidReason;

$y = (int)($_POST['y'] ?? 1403);
$m = (int)($_POST['m'] ?? 12);
$d = (int)($_POST['d'] ?? 30);

$result = null;
$nextValid = null;
$prevValid = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = Jalali::validate($y, $m, $d);

    if (!$result->valid) {
        // Compute next/previous valid day for recovery hint.
        $maxDay = Jalali::app()->validator()->maxDay($y, $m) ?? 31;
        if ($result->reason === InvalidReason::DayExceedsMaximum && $result->maxDay !== null) {
            $nextValid = Jalali::toGregorian($y, $m, 1)->toString('/');
        }
        if ($result->reason === InvalidReason::DayBelowMinimum) {
            $prevValid = Jalali::toGregorian($y, $m, 1)->toString('/');
        }
    }
}

require __DIR__ . '/../layout.php';
layout_start('اعتبارسنجی', 'validator');
?>

<p class="page-subtitle">بررسی صحت یک تاریخ هجری شمسی و نمایش دلیل دقیق عدم اعتبار (ماه خارج از محدوده، روز بیش از حد، و...).</p>

<section class="card">
  <h2>فرم اعتبارسنجی</h2>
  <form method="post" action="">
    <div class="form-row">
      <div class="form-field" style="min-width:5rem">
        <label>سال</label>
        <input type="number" name="y" value="<?= htmlspecialchars((string)$y) ?>" required>
      </div>
      <div class="form-field" style="min-width:4rem">
        <label>ماه</label>
        <input type="number" name="m" value="<?= htmlspecialchars((string)$m) ?>" min="1" max="12" required>
      </div>
      <div class="form-field" style="min-width:4rem">
        <label>روز</label>
        <input type="number" name="d" value="<?= htmlspecialchars((string)$d) ?>" min="1" max="31" required>
      </div>
      <div class="form-field">
        <button type="submit">بررسی کن</button>
      </div>
    </div>
  </form>
</section>

<?php if ($result !== null): ?>
<section class="card">
  <h2>نتیجه اعتبارسنجی</h2>
  <?php if ($result->valid): ?>
    <div class="callout callout-success">تاریخ <?= htmlspecialchars(sprintf('%04d/%02d/%02d', $y, $m, $d)) ?> معتبر است.</div>
  <?php else: ?>
    <div class="callout callout-error">تاریخ <?= htmlspecialchars(sprintf('%04d/%02d/%02d', $y, $m, $d)) ?> نامعتبر است.</div>
    <dl style="margin-top:1rem">
      <?= kv('دلیل', $result->reason?->description() ?? 'نامشخص') ?>
      <?= kv('کد دلیل', $result->reason?->name ?? '') ?>
      <?php if ($result->maxDay !== null): ?>
        <?= kv('حداکثر روز مجاز', (string)$result->maxDay) ?>
      <?php endif; ?>
    </dl>
    <?php if ($nextValid !== null): ?>
      <p class="page-subtitle" style="margin-top:1rem">نکته: اول همان ماه برابر است با <?= htmlspecialchars($nextValid) ?> (میلادی).</p>
    <?php endif; ?>
  <?php endif; ?>
</section>
<?php endif; ?>

<section class="card">
  <h2>حداکثر روز هر ماه (برای سال <?= htmlspecialchars((string)$y) ?>)</h2>
  <table class="cal">
    <thead>
      <tr>
        <th>ماه</th>
        <th>حداکثر روز</th>
        <th>نوع شکست</th>
      </tr>
    </thead>
    <tbody>
      <?php for ($mm = 1; $mm <= 12; $mm++): ?>
        <?php
        $max = Jalali::app()->validator()->maxDay($y, $mm);
        $kind = match (true) {
            $mm <= 6 => 'اول ماه‌های ۳۱ روزه',
            $mm < 12 => 'ماه‌های ۳۰ روزه',
            default => LeapYearCheckerIsLeap($y) ? 'اسفند کبیسه (۳۰)' : 'اسفند عادی (۲۹)',
        };
        ?>
        <tr>
          <td><?= $mm ?></td>
          <td><?= htmlspecialchars((string)$max) ?></td>
          <td class="text-dim"><?= htmlspecialchars($kind) ?></td>
        </tr>
      <?php endfor; ?>
    </tbody>
  </table>
</section>
<?php
layout_end();

/**
 * Local helper kept here to avoid touching the layout file.
 */
function LeapYearCheckerIsLeap(int $y): bool
{
    return \Jalali\Calendar\LeapYearChecker::isLeap($y);
}
