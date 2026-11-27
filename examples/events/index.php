<?php

declare(strict_types=1);

/**
 * Event dispatcher inspector example.
 *
 * Demonstrates the EDA layer by registering listeners on the four
 * core events (DateConverted, DateFormatted, DateValidated,
 * NumberTranslated) and performing several operations in a single
 * request. The captured events are displayed in a live log.
 *
 * An AJAX endpoint (?action=trigger) repeats the trigger sequence on
 * demand so visitors can refresh the log without reloading the page.
 */

require __DIR__ . '/../bootstrap.php';

use Jalali\Event\DateConvertedEvent;
use Jalali\Event\DateFormattedEvent;
use Jalali\Event\DateValidatedEvent;
use Jalali\Event\NumberTranslatedEvent;
use Jalali\Facade\Jalali;

/**
 * @return array<int, array{ts:string, name:string, payload:string}>
 */
function trigger_events(): array
{
    // Reset the singleton so listeners are re-registered cleanly each call.
    Jalali::setApplication(null);
    $app = Jalali::app();
    $log = [];

    $app->dispatcher()->subscribe(
        DateConvertedEvent::class,
        static function (DateConvertedEvent $e) use (&$log): DateConvertedEvent {
            $log[] = [
                'ts'      => \date('H:i:s'),
                'name'    => 'DateConverted',
                'payload' => \sprintf(
                    '%d/%d/%d → %d/%d/%d (%s)',
                    $e->sourceYear, $e->sourceMonth, $e->sourceDay,
                    $e->targetYear, $e->targetMonth, $e->targetDay,
                    $e->direction,
                ),
            ];
            return $e;
        },
    );
    $app->dispatcher()->subscribe(
        DateFormattedEvent::class,
        static function (DateFormattedEvent $e) use (&$log): DateFormattedEvent {
            $log[] = [
                'ts'      => \date('H:i:s'),
                'name'    => 'DateFormatted',
                'payload' => \sprintf('format=%s, tz=%s, output=%s', $e->format, $e->timezoneName, $e->output),
            ];
            return $e;
        },
    );
    $app->dispatcher()->subscribe(
        DateValidatedEvent::class,
        static function (DateValidatedEvent $e) use (&$log): DateValidatedEvent {
            $reason = $e->reason === null ? '—' : $e->reason->name;
            $log[] = [
                'ts'      => \date('H:i:s'),
                'name'    => 'DateValidated',
                'payload' => \sprintf('%d/%d/%d → %s (%s)', $e->year, $e->month, $e->day, $e->valid ? 'valid' : 'invalid', $reason),
            ];
            return $e;
        },
    );
    $app->dispatcher()->subscribe(
        NumberTranslatedEvent::class,
        static function (NumberTranslatedEvent $e) use (&$log): NumberTranslatedEvent {
            $log[] = [
                'ts'      => \date('H:i:s'),
                'name'    => 'NumberTranslated',
                'payload' => \sprintf('%s → %s (%s)', $e->input, $e->output, $e->direction),
            ];
            return $e;
        },
    );

    // Trigger a representative sequence of operations. The
    // NumberTranslatedEvent is dispatched manually because the
    // low-level NumberLocalizer does not emit it by default; the
    // example below shows the pattern consumers would use.
    Jalali::toJalali(2024, 8, 5);
    Jalali::toGregorian(1403, 5, 15);
    Jalali::format('l d F Y', \time(), null, true);
    Jalali::validate(1403, 13, 1);
    Jalali::validate(1403, 5, 15);

    // Demonstrate dispatching NumberTranslatedEvent for the localiser.
    $persianOutput = $app->numberLocalizer()->toPersian('1403/05/15');
    $app->dispatcher()->dispatch(new NumberTranslatedEvent(
        input: '1403/05/15',
        output: $persianOutput,
        direction: 'to_persian',
        separator: \Jalali\Localization\PersianSeparator::DecimalPersian,
    ));
    $asciiOutput = $app->numberLocalizer()->toAscii('۱۴۰۳/۰۵/۱۵');
    $app->dispatcher()->dispatch(new NumberTranslatedEvent(
        input: '۱۴۰۳/۰۵/۱۵',
        output: $asciiOutput,
        direction: 'to_ascii',
        separator: \Jalali\Localization\PersianSeparator::DecimalPersian,
    ));

    return $log;
}

// AJAX endpoint returns the log as JSON.
if (($_GET['action'] ?? '') === 'trigger') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['entries' => trigger_events()], JSON_UNESCAPED_UNICODE);
    return;
}

// Default render: trigger once and display.
$entries = trigger_events();

require __DIR__ . '/../layout.php';
layout_start('رویدادها', 'events');
?>

<p class="page-subtitle">
  نمایش زنده‌ی event هایی که توسط عملیات‌های مختلف کتابخانه تولید می‌شوند.
  هر کلیک روی «اجرای دوباره» تمام event ها را در یک درخواست جدید تولید می‌کند.
</p>

<section class="card">
  <h2>کنترل</h2>
  <button id="btn-rerun">اجرای دوباره</button>
  <button id="btn-clear" class="secondary">پاک‌سازی لاگ</button>
  <span class="text-dim" style="margin-right:1rem">تعداد: <span id="entry-count"><?= count($entries) ?></span></span>
</section>

<section class="card">
  <h2>لاگ زنده‌ی رویدادها</h2>
  <div class="event-log" id="log">
    <?php foreach ($entries as $e): ?>
      <div class="entry">
        <span class="ts"><?= htmlspecialchars($e['ts']) ?></span>
        <span class="name"><?= htmlspecialchars($e['name']) ?></span>
        <span class="payload persian"><?= htmlspecialchars($e['payload']) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="card">
  <h2>چهار event اصلی</h2>
  <div class="grid grid-2">
    <div>
      <h3 class="text-blue">DateConvertedEvent</h3>
      <p class="text-dim">هر بار که Jalali::toJalali یا toGregorian فراخوانی شود.</p>
    </div>
    <div>
      <h3 class="text-blue">DateFormattedEvent</h3>
      <p class="text-dim">هر بار که Jalali::format اجرا شود.</p>
    </div>
    <div>
      <h3 class="text-blue">DateValidatedEvent</h3>
      <p class="text-dim">هر بار که Jalali::validate اجرا شود.</p>
    </div>
    <div>
      <h3 class="text-blue">NumberTranslatedEvent</h3>
      <p class="text-dim">هر بار که NumberLocalizer::toPersian/toAscii اجرا شود.</p>
    </div>
  </div>
</section>
<script src="/assets/js/events.js"></script>
<?php
layout_end();
