<?php

declare(strict_types=1);

/**
 * Interactive Jalali <-> Gregorian date converter.
 *
 * Renders a form letting the visitor enter either a Jalali or a
 * Gregorian date, performs the conversion in the same request and
 * displays the result with auxiliary information (weekday, season,
 * animal-year, leap status). The page is fully server-side rendered
 * for users without JavaScript.
 */

require __DIR__ . '/../bootstrap.php';

use Jalali\Facade\Jalali;

$direction = $_POST['direction'] ?? 'to_jalali';
$y = (int)($_POST['y'] ?? 1403);
$m = (int)($_POST['m'] ?? 5);
$d = (int)($_POST['d'] ?? 15);

$result = null;
$error = null;
$aux = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($direction === 'to_jalali') {
            $r = Jalali::toJalali($y, $m, $d);
            $result = $r->toString('/');
            $jY = $r->targetYear;
            $jM = $r->targetMonth;
            $jD = $r->targetDay;
            $aux = [
                'روز هفته' => Jalali::format('l', \mktime(12, 0, 0, $m, $d, $y), null, false),
                'فصل'       => '',
                'حیوان سال' => '',
                'سال کبیسه' => '',
            ];
            // Compute the auxiliary info from the Jalali triple.
            $aux['فصل']       = Jalali::toJalali($y, $m, $d)->targetYear
                ? \Jalali\Calendar\JalaliSeason::fromMonth($r->targetMonth)->fullName()
                : '';
            $aux['حیوان سال'] = \Jalali\Calendar\JalaliAnimal::fromYear($r->targetYear)->fullName();
            $aux['سال کبیسه'] = \Jalali\Calendar\LeapYearChecker::isLeap($r->targetYear) ? 'بله' : 'خیر';
        } else {
            $r = Jalali::toGregorian($y, $m, $d);
            $result = $r->toString('/');
            $aux = [
                'روز هفته (Gregorian)' => \date('l', \mktime(12, 0, 0, $r->targetMonth, $r->targetDay, $r->targetYear)),
                'کبیسه (Gregorian)' => ((int)$r->targetYear % 4 === 0 && ((int)$r->targetYear % 100 !== 0 || (int)$r->targetYear % 400 === 0)) ? 'بله' : 'خیر',
            ];
        }
    } catch (\Throwable $e) {
        $error = $e->getMessage();
    }
}

require __DIR__ . '/../layout.php';
layout_start('تبدیل تاریخ', 'converter');
?>

<p class="page-subtitle">تبدیل دوطرفه بین تاریخ میلادی و هجری شمسی همراه با اطلاعات کمکی (روز هفته، فصل، حیوان سال، کبیسه).</p>

<section class="card">
  <h2>فرم تبدیل</h2>
  <form method="post" action="">
    <div class="form-row">
      <div class="form-field">
        <label>جهت تبدیل</label>
        <select name="direction">
          <option value="to_jalali" <?= $direction === 'to_jalali' ? 'selected' : '' ?>>میلادی ← شمسی</option>
          <option value="to_gregorian" <?= $direction === 'to_gregorian' ? 'selected' : '' ?>>شمسی ← میلادی</option>
        </select>
      </div>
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
        <button type="submit">تبدیل کن</button>
      </div>
    </div>
  </form>
</section>

<?php if ($error !== null): ?>
  <div class="callout callout-error">خطا: <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if ($result !== null): ?>
<section class="card">
  <h2>نتیجه</h2>
  <div class="output persian"><?= htmlspecialchars($result) ?></div>
  <dl style="margin-top:1rem">
    <?php foreach ($aux as $label => $value): ?>
      <?= kv($label, $value) ?>
    <?php endforeach; ?>
  </dl>
</section>
<?php endif; ?>

<section class="card">
  <h2>مرجع سریع</h2>
  <div class="grid grid-2">
    <div>
      <h3 class="text-blue">۱۴۰۳/۰۱/۰۱ → ?</h3>
      <p class="persian"><?= Jalali::toGregorian(1403, 1, 1)->toString('/') ?></p>
    </div>
    <div>
      <h3 class="text-blue">2024/08/05 → ?</h3>
      <p class="persian"><?= Jalali::toJalali(2024, 8, 5)->toString('/') ?></p>
    </div>
  </div>
</section>
<?php
layout_end();
