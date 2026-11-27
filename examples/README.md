# Examples

A collection of graphical views that exercise every public surface of the
Jalali library. The examples are served by PHP's built-in server and
share a single dark-slate RTL-aware theme.

## Quick start

From the project root:

```bash
php -S localhost:8080 -t examples examples/router.php
```

Then open http://localhost:8080/ in your browser.

> The router (`examples/router.php`) maps every `/<example>/` URL to the
> matching `examples/<example>/index.php` and serves static assets from
> `examples/assets/` verbatim. Unknown paths return a 404.

## Available examples

| Path             | Description |
| ---------------- | ----------- |
| `/`                | Landing page with live clock, weekday/season/animal info, and a card index of every example. |
| `/realtime-clock/` | Large clock face updated every second via AJAX against a JSON endpoint. Supports pause and display-mode toggles. |
| `/converter/`      | POST form that converts a date between Gregorian and Jalali, with weekday, season, animal-year and leap-flag auxiliary info. |
| `/formatter/`      | Live format-string editor with 38 clickable tokens (click-to-append), 9 preset templates and an ASCII/Persian-digit toggle. |
| `/validator/`      | Validates a Jalali triple and shows the typed `InvalidReason`, the maximum allowed day on overflow, and a per-month maximum day table. |
| `/calendar/`       | Full-month visual grid (Saturday-first, Friday last) with prev/next month and year navigation and per-cell Gregorian cross-reference. |
| `/wordifier/`      | Dropdown + numeric input drives `JalaliWordifier::word()` across all 9 `WordType` categories (month, weekday, animal, season, day cardinal, year cardinal). |
| `/events/`         | Subscribes to all four core events and runs a representative operation sequence; an AJAX endpoint replays the sequence on demand. |

## How the examples consume the library

Every example file starts with:

```php
require __DIR__ . '/../bootstrap.php';
```

The bootstrap (`examples/bootstrap.php`) prefers `vendor/autoload.php`
when the package has been installed through composer and falls back to
`src/autoload.php` for source-checkout usage. Either way, the full
`Jalali\` namespace becomes available.

Examples then either use the static facade:

```php
use Jalali\Facade\Jalali;
echo Jalali::format('Y/m/d');
```

…or directly instantiate services through the `Application` bootstrap:

```php
use Jalali\Application\Application;
$app = new Application();
echo $app->formattingController()->format('Y/m/d');
```

## File layout

```
examples/
├── index.php              # Landing page
├── router.php             # PHP built-in server router
├── bootstrap.php          # Autoloader bootstrap
├── layout.php             # Shared layout_start/layout_end/kv/callout helpers
├── nav.php                # 8-item navigation builder
├── assets/
│   ├── css/styles.css     # ~280 lines of self-contained dark theme CSS
│   └── js/
│       ├── realtime.js    # Real-time clock controller
│       └── events.js      # Event log controller
├── realtime-clock/index.php
├── converter/index.php
├── formatter/index.php
├── validator/index.php
├── calendar/index.php
├── wordifier/index.php
└── events/index.php
```

## Notes

- The examples are **production-grade demonstration code**. They are
  intentionally simple and easy to read; they are not meant to be used
  as the front-end of a real application.
- Every page is fully functional **without JavaScript**: the
  `realtime-clock` page degrades to a static "…" placeholder (the
  clock updates require JS), but all form-driven examples work with
  JS disabled.
- The design system is **self-contained**: no external CSS or JS is
  loaded. The only external resource is the `Vazirmatn` font family
  reference, which gracefully falls back to the system fonts when
  Vazirmatn is not installed.
