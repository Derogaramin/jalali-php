# Jalali

A pure-PHP 8.4 Solar Hijri (Jalali) date and time library built with
MVC separation and Event-Driven Architecture. Zero external
dependencies, fully object-oriented, designed as a complementary
package inside larger applications.

[![CI](https://github.com/Derogaramin/jalali-php/actions/workflows/ci.yml/badge.svg)](./.github/workflows/ci.yml)
[![PHP](https://img.shields.io/badge/PHP-%3E%3D%208.4-777BB4.svg)](https://www.php.net/)
[![License](https://img.shields.io/badge/license-MIT-blue.svg)](./LICENSE)

---

## Highlights

- **Pure OO API** — no global functions; everything is reached through
  classes, interfaces, traits and backed enums.
- **MVC separation** — `Models`, `Views` and `Controllers` form a clean
  three-tier pipeline; the formatter never reaches into the converter
  and vice versa.
- **Event-Driven Architecture** — every operation dispatches a typed
  event through a priority-aware dispatcher. Listeners can short-circuit
  propagation or defer processing through an in-memory async queue.
- **Zero dependencies** — only `php >= 8.4`. No composer packages, no
  PSR interfaces pulled in, no PHPUnit. The bundled test runner is
  hand-written.
- **Backed enums everywhere** — `JalaliMonth`, `JalaliWeekday`,
  `JalaliSeason`, `JalaliAnimal`, `Digit`, `PersianSeparator`,
  `WordType`, `InvalidReason`, `FormatToken`, `StrftimeToken`,
  `ListenerPriority`. No magic strings.
- **Immutable value objects** — `JalaliDate`, `ConversionResult`,
  `ValidationResult` are immutable; mutating operations return clones.
- **CLI tool** — `bin/jalali` exposes seven sub-commands.
- **Comprehensive tests** — 109 unit tests, 230 assertions, all green.

## Installation

```bash
composer require derogaramin/jalali-php
```

For source-checkout usage without composer, the bundled
`src/autoload.php` provides a minimal PSR-4 loader:

```php
require 'path/to/jalali/src/autoload.php';
```

## Quick start

### Via the static facade

```php
use Jalali\Facade\Jalali;

// Format the current time.
echo Jalali::format('Y/m/d H:i:s');                       // 1405/09/06 14:30:00
echo Jalali::format('l d F Y', persianDigits: true);      // جمعه ۰۶ آذر ۱۴۰۵

// Convert dates.
echo Jalali::toJalali(2024, 8, 5)->toString('/');         // 1403/05/15
echo Jalali::toGregorian(1403, 5, 15)->toString('/');     // 2024/08/05

// Validate.
$r = Jalali::validate(1403, 13, 1);
var_dump($r->valid, $r->reason?->description());          // false / "month must be between 1 and 12"

// strftime-style template.
echo Jalali::strftime('%Y-%m-%d %H:%M:%S');               // 1405-09-06 14:30:00

// Build a Unix timestamp from a Jalali date.
$ts = Jalali::mktime(0, 0, 0, 5, 15, 1403, 'Asia/Tehran');

// Get a structured array (matches the legacy jgetdate() shape).
$info = Jalali::getDate(time(), 'Asia/Tehran', persian: true);
```

### Via dependency injection

```php
use Jalali\Application\Application;
use Jalali\Controllers\FormattingController;

$app = new Application();
$fmt = $app->formattingController();
echo $fmt->format('Y/m/d', null, 'Asia/Tehran', true);
```

### Subscribing to events

```php
use Jalali\Event\DateConvertedEvent;
use Jalali\Event\ListenerPriority;
use Jalali\Facade\Jalali;

Jalali::app()->dispatcher()->subscribe(
    DateConvertedEvent::class,
    static function (DateConvertedEvent $e): DateConvertedEvent {
        error_log("converted {$e->sourceYear}/{$e->sourceMonth}/{$e->sourceDay} -> {$e->targetYear}/{$e->targetMonth}/{$e->targetDay}");
        return $e;
    },
    ListenerPriority::High,
);

Jalali::toJalali(2024, 8, 5);  // triggers the listener
```

### Async events

```php
use Jalali\Event\EventDispatcher;
use Jalali\Event\InMemoryAsyncQueue;

$queue = new InMemoryAsyncQueue();
$dispatcher = new EventDispatcher($queue);
// Register listeners on $dispatcher...
$dispatcher->dispatch(new DateConvertedEvent(2024, 8, 5, 1403, 5, 15, 'to_jalali'));
echo $queue->pending();              // 1
$queue->drain($dispatcher);          // processes the queued event
```

## Architecture overview

```
src/
├── Calendar/         Enums + JalaliDate value object + LeapYearChecker
├── Converter/        ConverterInterface, JalaliGregorianConverter, ConversionResult
├── Localization/     Digit + PersianSeparator enums, NumberLocalizer
├── Wordifier/        WordType enum, WordifierInterface, JalaliWordifier
├── Validator/        InvalidReason enum, ValidationResult, DateValidator
├── Formatter/        FormatToken + StrftimeToken enums, JalaliFormatter, StrftimeFormatParser
├── Event/            EDA infrastructure + 5 concrete events
├── Container/        ContainerInterface + ServiceContainer
├── Traits/           TimeZoneAwareTrait, NumberAwareTrait, SingletonTrait
├── Models/           JalaliDateModel, GregorianDateModel
├── Views/            StringView, ArrayView, DateView
├── Controllers/      DateController, ConversionController, FormattingController, ValidationController
├── Application/      ServiceProvider, Application
├── Facade/           Jalali static facade
└── Exception/        JalaliException hierarchy
```

## Format token reference

### `Jalali::format()` — single-character tokens

| Token | Meaning | Example |
| ----- | ------- | ------- |
| `Y`   | 4-digit Jalali year | `1403` |
| `y`   | 2-digit year | `03` |
| `m`   | Month padded | `05` |
| `n`   | Month no pad | `5` |
| `d`   | Day padded | `15` |
| `j`   | Day no pad | `15` |
| `F`   | Month name full | `مرداد` |
| `M`   | Month name short | `مر` |
| `l`   | Weekday full | `دوشنبه` |
| `D`   | Weekday short | `د` |
| `H`   | Hour 24 (padded) | `18` |
| `i`   | Minute (padded) | `30` |
| `s`   | Second (padded) | `00` |
| `a`   | Meridiem short | `ب.ظ` |
| `A`   | Meridiem full | `بعد از ظهر` |
| `V`   | Year spelled out | `هزار و چهارصد و سه` |
| `q`   | Animal year | `نهنگ` |
| `L`   | Leap flag | `1` |
| `z`   | Day of year (0-based) | `138` |
| `t`   | Days in month | `31` |
| `U`   | Unix timestamp | `1722855600` |
| `O`   | Timezone offset | `+0330` |
| `P`   | Timezone abbreviation | `IRST` |
| `r`   | RFC-style composite | `18:30:00 +0330 دوشنبه، 15 مرداد 1403` |
| `c`   | ISO-style composite | `1403/5/15 ،18:30:00 IRST` |
| `\X`  | Literal next char | `Y \i\s Y` → `1403 is 1403` |

### `Jalali::strftime()` — `%X` tokens

| Token | Meaning |
| ----- | ------- |
| `%Y`  | 4-digit year |
| `%y`  | 2-digit year |
| `%m`  | Month padded |
| `%d`  | Day padded |
| `%B`  | Month name full |
| `%b` / `%h` | Month name short |
| `%A`  | Weekday full |
| `%a`  | Weekday short |
| `%H`  | Hour 24 padded |
| `%M`  | Minute padded |
| `%S`  | Second padded |
| `%p`  | Meridiem full |
| `%P`  | Meridiem short |
| `%T`  | `%H:%M:%S` |
| `%F`  | `%Y-%m-%d` |
| `%D`  | `%y/%m/%d` |
| `%%`  | Literal `%` |
| `%n`  | Newline |
| `%t`  | Tab |

See the [`FormatToken`](./src/Formatter/FormatToken.php) and
[`StrftimeToken`](./src/Formatter/StrftimeToken.php) enums for the
complete list.

## CLI

```bash
bin/jalali now 'Y/m/d H:i:s' --persian
bin/jalali format 1722855600 'l d F Y'
bin/jalali to-jalali 2024 8 5
bin/jalali to-gregorian 1403 5 15
bin/jalali validate 1403 13 1
bin/jalali digits fa '1403/05/15'
```

## Testing

```bash
php tests/run.php
```

The runner is hand-written and ships under `tests/Runner/`. It discovers
every `test*()` method on subclasses of `TestCase` found under
`tests/Unit/`, executes them, and prints a colored summary. Exit code
is `0` on success and `1` on failure.

## License

MIT — see [LICENSE](./LICENSE).

Copyright © 2026 [Amin Derogar](https://github.com/Derogaramin).
