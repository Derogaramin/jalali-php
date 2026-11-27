<?php

declare(strict_types=1);

/**
 * Wordifier playground.
 *
 * Lets the visitor pick a category (month name, weekday name, animal
 * year, season, day cardinal, year cardinal) and a numeric value, and
 * shows the matching Persian word. Useful for verifying the spelling
 * output and exploring the various lexical categories exposed by the
 * library.
 */

require __DIR__ . '/../bootstrap.php';

use Jalali\Facade\Jalali;
use Jalali\Wordifier\JalaliWordifier;
use Jalali\Wordifier\WordType;

$wordifier = new JalaliWordifier();

$categories = [
    'Month'         => ['label' => 'نام ماه (۱..۱۲)',                 'min' => 1, 'max' => 12, 'default' => 5],
    'MonthShort'    => ['label' => 'اختصار ماه (۱..۱۲)',               'min' => 1, 'max' => 12, 'default' => 7],
    'MonthZodiac'   => ['label' => 'برج ماه (۱..۱۲)',                  'min' => 1, 'max' => 12, 'default' => 1],
    'Weekday'       => ['label' => 'روز هفته (۰=شنبه..۶=جمعه)',         'min' => 0, 'max' => 6,  'default' => 2],
    'WeekdayShort'  => ['label' => 'اختصار روز هفته',                   'min' => 0, 'max' => 6,  'default' => 0],
    'Season'        => ['label' => 'فصل از ماه (۱..۱۲)',                'min' => 1, 'max' => 12, 'default' => 7],
    'AnimalYear'    => ['label' => 'حیوان سال (مثلاً ۱۴۰۳)',            'min' => 1, 'max' => 9999, 'default' => 1403],
    'Day'           => ['label' => 'روز ماه به حروف (۱..۳۱)',           'min' => 1, 'max' => 31, 'default' => 15],
    'YearCardinal'  => ['label' => 'سال به حروف (۰..۹۹۹۹)',             'min' => 0, 'max' => 9999, 'default' => 1403],
];

$category = $_POST['category'] ?? 'Month';
$value    = (int)($_POST['value'] ?? ($categories[$category]['default'] ?? 1));

$result = '';
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($categories[$category])) {
    try {
        // WordType is a backed enum keyed by string codes (mm/rh/ss/...)
        // so we cannot use from($categoryName); build a name→case map.
        $byName = [];
        foreach (WordType::cases() as $case) {
            $byName[$case->name] = $case;
        }
        if (!isset($byName[$category])) {
            throw new \InvalidArgumentException("Unknown wordifier category: $category");
        }
        $result = $wordifier->word($byName[$category], $value);
    } catch (\Throwable $e) {
        $error = $e->getMessage();
    }
}

require __DIR__ . '/../layout.php';
layout_start('عدد به حروف', 'wordifier');
?>

<p class="page-subtitle">تبدیل اعداد به معادل‌های حروفی فارسی (نام ماه، روز هفته، حیوان سال، فصل، روز/سال به حروف).</p>

<section class="card">
  <h2>فرم تولید</h2>
  <form method="post" action="">
    <div class="form-row">
      <div class="form-field">
        <label>دسته</label>
        <select name="category" id="cat-select">
          <?php foreach ($categories as $key => $info): ?>
            <option value="<?= htmlspecialchars($key) ?>" <?= $category === $key ? 'selected' : '' ?>>
              <?= htmlspecialchars($info['label']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-field" style="min-width:8rem">
        <label>مقدار</label>
        <input type="number" name="value" value="<?= htmlspecialchars((string)$value) ?>" required>
      </div>
      <div class="form-field">
        <button type="submit">تولید کن</button>
      </div>
    </div>
  </form>
</section>

<?php if ($error !== null): ?>
  <div class="callout callout-error">خطا: <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if ($result !== ''): ?>
<section class="card">
  <h2>نتیجه</h2>
  <div class="output persian" style="font-size:1.4rem; text-align:center; padding:1.5rem">
    <?= htmlspecialchars($result) ?>
  </div>
</section>
<?php endif; ?>

<section class="card">
  <h2>نمونه‌های سریع</h2>
  <div class="grid grid-3">
    <div>
      <h3 class="text-blue">نام ماه‌ها</h3>
      <ul style="list-style:none;padding:0">
        <?php for ($i = 1; $i <= 12; $i++): ?>
          <li class="persian"><?= Jalali::toPersianDigits((string)$i) ?> → <?= htmlspecialchars($wordifier->word(WordType::Month, $i)) ?></li>
        <?php endfor; ?>
      </ul>
    </div>
    <div>
      <h3 class="text-blue">روزهای هفته</h3>
      <ul style="list-style:none;padding:0">
        <?php for ($i = 0; $i <= 6; $i++): ?>
          <li class="persian"><?= Jalali::toPersianDigits((string)$i) ?> → <?= htmlspecialchars($wordifier->word(WordType::Weekday, $i)) ?></li>
        <?php endfor; ?>
      </ul>
    </div>
    <div>
      <h3 class="text-blue">حیوانات سال</h3>
      <ul style="list-style:none;padding:0">
        <?php for ($i = 1400; $i <= 1411; $i++): ?>
          <li class="persian"><?= Jalali::toPersianDigits((string)$i) ?> → <?= htmlspecialchars($wordifier->word(WordType::AnimalYear, $i)) ?></li>
        <?php endfor; ?>
      </ul>
    </div>
  </div>
</section>

<section class="card">
  <h2>سال‌های کلیدی به حروف</h2>
  <div class="grid grid-3">
    <?php
    $years = [1300, 1357, 1378, 1379, 1388, 1399, 1403, 1404, 1405, 1500, 2000, 9999];
    foreach ($years as $year):
    ?>
      <div class="kv">
        <dt><?= Jalali::toPersianDigits((string)$year) ?></dt>
        <dd><?= htmlspecialchars($wordifier->word(WordType::YearCardinal, $year)) ?></dd>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php
layout_end();
