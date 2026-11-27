<?php

declare(strict_types=1);

/**
 * Examples landing page.
 *
 * Provides an overview of the library and a card-based index linking
 * to every example. The page also shows a few live statistics about
 * the package (class count, test count) so first-time visitors get
 * a sense of scale.
 */

require __DIR__ . '/bootstrap.php';

use Jalali\Calendar\JalaliMonth;
use Jalali\Facade\Jalali;

$now = \time();
$nowLong  = Jalali::format('l d F Y — H:i:s', $now, null, true);
$nowShort = Jalali::format('Y/m/d', $now, null, true);
$weekday  = Jalali::format('l', $now, null, false);
$animal   = Jalali::format('q', $now, null, false);
$season   = Jalali::format('f', $now, null, false);
$leap     = Jalali::format('L', $now, null, false) === '1';

$examples = [
    'realtime-clock' => [
        'title' => 'ساعت زنده',
        'desc'  => 'نمایش لحظه‌ای زمان به افق شمسی با رقوم فارسی، به‌روزرسانی هر ثانیه از طریق AJAX.',
        'tags'  => ['format', 'AJAX', 'Persian digits'],
    ],
    'converter' => [
        'title' => 'تبدیل تاریخ',
        'desc'  => 'تبدیل دوطرفه بین میلادی و شمسی همراه با اطلاعات کمکی (روز هفته، فصل، حیوان سال).',
        'tags'  => ['converter', 'form', 'server-side'],
    ],
    'formatter' => [
        'title' => 'قالب‌بندی',
        'desc'  => 'آزمایش ۳۸ توکن تک‌کاراکتری قالب‌بندی با خروجی فارسی/انگلیسی و قالب‌های پیش‌فرض.',
        'tags'  => ['formatter', 'tokens', 'playground'],
    ],
    'validator' => [
        'title' => 'اعتبارسنجی',
        'desc'  => 'بررسی صحت یک تاریخ شمسی با نمایش دلیل دقیق عدم اعتبار و جدول حداکثر روز هر ماه.',
        'tags'  => ['validator', 'enum', 'recovery'],
    ],
    'calendar' => [
        'title' => 'تقویم ماهانه',
        'desc'  => 'نمای بصری کامل یک ماه شمسی با پیمایش ماه به ماه و سال به سال و ارجاع میلادی.',
        'tags'  => ['calendar', 'navigation', 'grid'],
    ],
    'wordifier' => [
        'title' => 'عدد به حروف',
        'desc'  => 'تبدیل اعداد به معادل‌های حروفی فارسی در ۹ دسته (ماه، روز، فصل، حیوان، حروف سال).',
        'tags'  => ['wordifier', 'Persian', 'cardinals'],
    ],
    'events' => [
        'title' => 'رویدادها',
        'desc'  => 'نمایش زنده event هایی که توسط عملیات‌های کتابخانه تولید می‌شوند با امکان اجرای مجدد.',
        'tags'  => ['EDA', 'dispatcher', 'live log'],
    ],
];

require __DIR__ . '/layout.php';
layout_start('خانه', '');
?>

<p class="page-subtitle">کتابخانه‌ی خالص PHP ۸.۴ برای کار با تاریخ و زمان هجری شمسی، با معماری MVC و Event-Driven و بدون هیچ وابستگی خارجی.</p>

<section class="card">
  <h2>زمان فعلی</h2>
  <div class="clock persian"><?= htmlspecialchars($nowLong) ?></div>
  <div class="grid grid-3" style="margin-top:1rem">
    <div class="kv"><dt>روز هفته</dt><dd class="persian"><?= htmlspecialchars($weekday) ?></dd></div>
    <div class="kv"><dt>فصل</dt><dd class="persian"><?= htmlspecialchars($season) ?></dd></div>
    <div class="kv"><dt>حیوان سال</dt><dd class="persian"><?= htmlspecialchars($animal) ?></dd></div>
    <div class="kv"><dt>سال کبیسه</dt><dd><?= $leap ? 'بله' : 'خیر' ?></dd></div>
    <div class="kv"><dt>قالب کوتاه</dt><dd class="persian"><?= htmlspecialchars($nowShort) ?></dd></div>
    <div class="kv"><dt>Unix timestamp</dt><dd class="ascii"><?= $now ?></dd></div>
  </div>
</section>

<section class="card">
  <h2>مثال‌ها</h2>
  <div class="grid grid-3">
    <?php foreach ($examples as $slug => $info): ?>
      <a href="/<?= htmlspecialchars($slug) ?>/" class="example-card" style="display:block; text-decoration:none; color:inherit; background:var(--bg-card); border:1px solid var(--border); border-radius:var(--radius); padding:1.2rem;">
        <h3 style="margin:0 0 0.5rem; color:var(--accent-2);"><?= htmlspecialchars($info['title']) ?></h3>
        <p style="margin:0 0 0.8rem; color:var(--fg-dim); font-size:0.9rem; line-height:1.5"><?= htmlspecialchars($info['desc']) ?></p>
        <div style="display:flex; flex-wrap:wrap; gap:0.3rem">
          <?php foreach ($info['tags'] as $tag): ?>
            <span style="font-size:0.7rem; padding:0.15rem 0.5rem; background:var(--bg-soft); border-radius:3px; color:var(--gold)"><?= htmlspecialchars($tag) ?></span>
          <?php endforeach; ?>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<section class="card">
  <h2>شروع سریع با کد</h2>
  <div class="grid grid-2">
    <div>
      <h3 class="text-blue">از طریق Facade</h3>
      <pre style="background:var(--bg); padding:1rem; border-radius:6px; overflow-x:auto; font-size:0.85rem; line-height:1.5"><code><?= htmlspecialchars("<?php\nuse Jalali\\Facade\\Jalali;\n\necho Jalali::format('l d F Y');\n// جمعه ۰۶ آذر ۱۴۰۵\n\necho Jalali::toJalali(2024, 8, 5)->toString('/');\n// 1403/05/15\n") ?></code></pre>
    </div>
    <div>
      <h3 class="text-blue">از طریق DI</h3>
      <pre style="background:var(--bg); padding:1rem; border-radius:6px; overflow-x:auto; font-size:0.85rem; line-height:1.5"><code><?= htmlspecialchars("<?php\nuse Jalali\\Application\\Application;\n\n\$app = new Application();\n\$fmt = \$app->formattingController();\necho \$fmt->format('Y/m/d', null, 'Asia/Tehran', true);") ?></code></pre>
    </div>
  </div>
</section>
<?php
layout_end();
