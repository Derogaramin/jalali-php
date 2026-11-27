# Jalali — کتابخانه تاریخ و زمان هجری شمسی

کتابخانه‌ی خالص PHP 8.4 برای کار با تاریخ و زمان هجری شمسی (جلالی)،
ساخته‌شده با معماری MVC و Event-Driven. بدون هیچ وابستگی خارجی،
کاملاً شیءگرا، طراحی‌شده برای استفاده به‌عنوان پکیج مکمل درون
پروژه‌های بزرگ‌تر.

[![CI](https://github.com/Derogaramin/jalali-php/actions/workflows/ci.yml/badge.svg)](./.github/workflows/ci.yml)
[![PHP](https://img.shields.io/badge/PHP-%3E%3D%208.4-777BB4.svg)](https://www.php.net/)
[![License](https://img.shields.io/badge/license-MIT-blue.svg)](./LICENSE)

---

## ویژگی‌ها

- **API کاملاً شیءگرا** — هیچ تابع سراسری وجود ندارد؛ همه‌چیز از طریق
  کلاس، اینترفیس، traits و enum های backed قابل دسترسی است.
- **تفکیک MVC** — `Models`، `Views` و `Controllers` یک خط لوله‌ی سه‌لایه‌ای
  تمیز تشکیل می‌دهند؛ formatter هرگز به converter دست نمی‌زند و برعکس.
- **معماری Event-Driven** — هر عملیات یک event تایپ‌دار از طریق dispatcher
  با پشتیبانی اولویت ارسال می‌کند. listener ها می‌توانند propagation را
  قطع کنند یا پردازش را به صف async درون‌حافظه‌ای موکول کنند.
- **بدون وابستگی** — فقط `php >= 8.4`. هیچ پکیج composer ای، هیچ PSR
  خارجی، بدون PHPUnit. تست‌رانر اختصاصی از صفر نوشته شده است.
- **Enum های Backed در همه‌جا** — `JalaliMonth`، `JalaliWeekday`،
  `JalaliSeason`، `JalaliAnimal`، `Digit`، `PersianSeparator`،
  `WordType`، `InvalidReason`، `FormatToken`، `StrftimeToken`،
  `ListenerPriority`. هیچ string جادویی.
- **Value Object های Immutable** — `JalaliDate`، `ConversionResult` و
  `ValidationResult` تغییرناپذیرند؛ عملیات تغییر-producing یک clone برمی‌گرداند.
- **ابزار CLI** — `bin/jalali` با هفت زیردستور.
- **تست‌های جامع** — ۱۰۹ تست واحد، ۲۳۰ assertion، همه سبز.

## نصب

```bash
composer require derogaramin/jalali-php
```

برای استفاده بدون composer، فایل `src/autoload.php` یک لودر PSR-4
سبک فراهم می‌کند:

```php
require 'path/to/jalali/src/autoload.php';
```

## شروع سریع

### از طریق Facade استاتیک

```php
use Jalali\Facade\Jalali;

// قالب‌بندی زمان فعلی
echo Jalali::format('Y/m/d H:i:s');                       // 1405/09/06 14:30:00
echo Jalali::format('l d F Y', persianDigits: true);      // جمعه ۰۶ آذر ۱۴۰۵

// تبدیل تاریخ
echo Jalali::toJalali(2024, 8, 5)->toString('/');         // 1403/05/15
echo Jalali::toGregorian(1403, 5, 15)->toString('/');     // 2024/08/05

// اعتبارسنجی
$r = Jalali::validate(1403, 13, 1);
var_dump($r->valid, $r->reason?->description());          // false / "month must be between 1 and 12"

// قالب strftime
echo Jalali::strftime('%Y-%m-%d %H:%M:%S');               // 1405-09-06 14:30:00

// ساخت timestamp از تاریخ جلالی
$ts = Jalali::mktime(0, 0, 0, 5, 15, 1403, 'Asia/Tehran');

// آرایه‌ی ساختاریافته (مشابه jgetdate قدیم)
$info = Jalali::getDate(time(), 'Asia/Tehran', persian: true);
```

### از طریق تزریق وابستگی

```php
use Jalali\Application\Application;
use Jalali\Controllers\FormattingController;

$app = new Application();
$fmt = $app->formattingController();
echo $fmt->format('Y/m/d', null, 'Asia/Tehran', true);
```

### اشتراک در event ها

```php
use Jalali\Event\DateConvertedEvent;
use Jalali\Event\ListenerPriority;
use Jalali\Facade\Jalali;

Jalali::app()->dispatcher()->subscribe(
    DateConvertedEvent::class,
    static function (DateConvertedEvent $e): DateConvertedEvent {
        error_log("تبدیل {$e->sourceYear}/{$e->sourceMonth}/{$e->sourceDay} -> {$e->targetYear}/{$e->targetMonth}/{$e->targetDay}");
        return $e;
    },
    ListenerPriority::High,
);

Jalali::toJalali(2024, 8, 5);  // listener را فعال می‌کند
```

### Event های Async

```php
use Jalali\Event\EventDispatcher;
use Jalali\Event\InMemoryAsyncQueue;

$queue = new InMemoryAsyncQueue();
$dispatcher = new EventDispatcher($queue);
// ثبت listener روی $dispatcher...
$dispatcher->dispatch(new DateConvertedEvent(2024, 8, 5, 1403, 5, 15, 'to_jalali'));
echo $queue->pending();              // 1
$queue->drain($dispatcher);          // event های در صف را پردازش می‌کند
```

## نمای کلی معماری

```
src/
├── Calendar/         Enum ها + JalaliDate value object + LeapYearChecker
├── Converter/        ConverterInterface، JalaliGregorianConverter، ConversionResult
├── Localization/     Enum های Digit و PersianSeparator، NumberLocalizer
├── Wordifier/        WordType enum، WordifierInterface، JalaliWordifier
├── Validator/        InvalidReason enum، ValidationResult، DateValidator
├── Formatter/        Enum های FormatToken و StrftimeToken، JalaliFormatter، StrftimeFormatParser
├── Event/            زیرساخت EDA + ۵ event مشخص
├── Container/        ContainerInterface + ServiceContainer
├── Traits/           TimeZoneAwareTrait، NumberAwareTrait، SingletonTrait
├── Models/           JalaliDateModel، GregorianDateModel
├── Views/            StringView، ArrayView، DateView
├── Controllers/      DateController، ConversionController، FormattingController، ValidationController
├── Application/      ServiceProvider، Application
├── Facade/           Jalali static facade
└── Exception/        سلسله‌مراتب JalaliException
```

## مرجع token های قالب‌بندی

### `Jalali::format()` — token های تک‌کاراکتری

| Token | معنی | مثال |
| ----- | ---- | ---- |
| `Y`   | سال چهار رقمی | `1403` |
| `y`   | سال دو رقمی | `03` |
| `m`   | ماه با صفر | `05` |
| `n`   | ماه بدون صفر | `5` |
| `d`   | روز با صفر | `15` |
| `j`   | روز بدون صفر | `15` |
| `F`   | نام کامل ماه | `مرداد` |
| `M`   | نام کوتاه ماه | `مر` |
| `l`   | روز هفته کامل | `دوشنبه` |
| `D`   | روز هفته کوتاه | `د` |
| `H`   | ساعت ۲۴ ساعته | `18` |
| `i`   | دقیقه | `30` |
| `s`   | ثانیه | `00` |
| `a`   | ق/ظ کوتاه | `ب.ظ` |
| `A`   | قبل/بعد از ظهر کامل | `بعد از ظهر` |
| `V`   | سال به حروف | `هزار و چهارصد و سه` |
| `q`   | حیوان سال | `نهنگ` |
| `L`   | پرچم کبیسه | `1` |
| `z`   | روز سال (از ۰) | `138` |
| `t`   | روزهای ماه | `31` |
| `U`   | Unix timestamp | `1722855600` |
| `O`   | اختلاف زمانی | `+0330` |
| `P`   | اختصار منطقه‌ی زمانی | `IRST` |
| `r`   | مرکب RFC | `18:30:00 +0330 دوشنبه، 15 مرداد 1403` |
| `c`   | مرکب ISO | `1403/5/15 ،18:30:00 IRST` |
| `\X`  | کاراکتر بعدی به‌صورت لفظی | `Y \i\s Y` → `1403 is 1403` |

### `Jalali::strftime()` — token های `%X`

| Token | معنی |
| ----- | ---- |
| `%Y`  | سال چهار رقمی |
| `%y`  | سال دو رقمی |
| `%m`  | ماه با صفر |
| `%d`  | روز با صفر |
| `%B`  | نام کامل ماه |
| `%b` / `%h` | نام کوتاه ماه |
| `%A`  | روز هفته کامل |
| `%a`  | روز هفته کوتاه |
| `%H`  | ساعت ۲۴ ساعته |
| `%M`  | دقیقه |
| `%S`  | ثانیه |
| `%p`  | قبل/بعد از ظهر کامل |
| `%P`  | ق/ظ کوتاه |
| `%T`  | `%H:%M:%S` |
| `%F`  | `%Y-%m-%d` |
| `%D`  | `%y/%m/%d` |
| `%%`  | `%` لفظی |
| `%n`  | خط جدید |
| `%t`  | تب |

برای لیست کامل به enum های
[`FormatToken`](./src/Formatter/FormatToken.php) و
[`StrftimeToken`](./src/Formatter/StrftimeToken.php) مراجعه کنید.

## CLI

```bash
bin/jalali now 'Y/m/d H:i:s' --persian
bin/jalali format 1722855600 'l d F Y'
bin/jalali to-jalali 2024 8 5
bin/jalali to-gregorian 1403 5 15
bin/jalali validate 1403 13 1
bin/jalali digits fa '1403/05/15'
```

## اجرای تست‌ها

```bash
php tests/run.php
```

رانر اختصاصی است و در `tests/Runner/` قرار دارد. این رانر تمام متدهای
`test*()` روی زیرکلاس‌های `TestCase` در `tests/Unit/` را کشف می‌کند،
اجرا می‌کند و یک خلاصه‌ی رنگی چاپ می‌کند. کد خروجی `0` در صورت موفقیت
و `1` در صورت شکست است.

## لایسنس

MIT — به [LICENSE](./LICENSE) مراجعه کنید.

کپی‌رایت © ۲۰۲۶ [Amin Derogar](https://github.com/Derogaramin).
