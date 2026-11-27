# Changelog

All notable changes to the **Jalali** library are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and the project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

Maintainer: [Amin Derogar](https://github.com/Derogaramin)

## [1.0.0] - 2026-11-27

### Added

- **Calendar layer** with four backed enums (`JalaliMonth`, `JalaliWeekday`,
  `JalaliSeason`, `JalaliAnimal`), the static `LeapYearChecker` implementing
  the 33-year cycle kabiseh algorithm, and the immutable `JalaliDate` value
  object with day-of-year, week-of-year, ISO weekday and `addDays()` arithmetic.
- **Localization layer** with the `Digit` (20 cases, ASCII + Persian) and
  `PersianSeparator` enums plus the stateless `NumberLocalizer` service that
  replaces the legacy `tr_num()` helper.
- **Converter layer** with `ConverterInterface`, `ConversionResult` DTO and
  `JalaliGregorianConverter` implementing the Solar Hijri <-> Gregorian
  translation with a 1-indexed month length resolution.
- **Wordifier layer** with `WordType` enum (9 backed cases replacing the
  original string keys) and `JalaliWordifier` covering month names, weekday
  names, zodiac, seasons, day-of-month cardinals and spelled-out years
  (0..9999 with century lookup for 12/13/14/19/20).
- **Validator layer** with `InvalidReason` enum (4 typed cases), the immutable
  `ValidationResult` DTO and `DateValidator` exposing `validate()`,
  `isValid()`, `ensureValid()` and `maxDay()` with leap-aware Esfand handling.
- **Formatter layer** with `FormatToken` (38 cases) and `StrftimeToken`
  (36 cases) enums, `FormatterInterface`, the `JalaliFormatter` (replaces
  `jdate()`) and `StrftimeFormatParser` (replaces `jstrftime()`). Backslash
  escape and `%`-style tokens are both supported; numeric output is
  optionally translated to Persian digits.
- **EDA layer** with `EventInterface` + `AbstractEvent`,
  `ListenerInterface`, `SubscriberInterface`, `EventDispatcherInterface`
  + `EventDispatcher`, `AsyncQueueInterface` + `InMemoryAsyncQueue`,
  `QueueableEventInterface`, and the `ListenerPriority` enum. Five
  concrete events ship out of the box: `DateConvertedEvent`,
  `DateFormattedEvent`, `DateValidatedEvent`, `NumberTranslatedEvent`
  and `TimestampCreatedEvent`.
- **Container layer** with the minimalist `ContainerInterface` and
  `ServiceContainer` providing factory caching (singleton behaviour),
  pre-built instance storage and a `has()` / `ids()` introspection.
- **Traits** `TimeZoneAwareTrait`, `NumberAwareTrait` and `SingletonTrait`
  for reuse across consumer-side services.
- **MVC layer** with two models (`JalaliDateModel`, `GregorianDateModel`),
  three views (`StringView`, `ArrayView`, `DateView`) and four controllers
  (`DateController`, `ConversionController`, `FormattingController`,
  `ValidationController`) that dispatch events through the EDA layer.
- **Application bootstrap** with `ServiceProvider` (registers all default
  services into a `ContainerInterface`) and `Application` (typed accessors
  for every service).
- **Static facade** `Jalali\Facade\Jalali` with `format()`, `strftime()`,
  `toJalali()`, `toGregorian()`, `validate()`, `dateModel()`,
  `toPersianDigits()`, `toAsciiDigits()`, `mktime()` and `getDate()`
  one-liners for callers that prefer convenience over explicit DI.
- **CLI tool** `bin/jalali` with seven sub-commands (`now`, `format`,
  `to-jalali`, `to-gregorian`, `validate`, `digits`, `help`) and
  `--persian` / `--ascii` flags.
- **Custom test runner** with `TestCase`, `AssertionException`,
  `TestResult` and `TestRunner` providing 11 assertion flavours and
  colored output. 109 unit tests across 8 suites cover every public
  surface of the library and pass on PHP 8.4.
- **PSR-4 autoload fallback** at `src/autoload.php` for source-checkout
  usage when composer is not installed.
- **Composer manifest** with PSR-4 autoloading (`Jalali\\` → `src/`),
  PSR-4 dev autoloading (`Jalali\\Tests\\` → `tests/`), `bin/jalali`
  declaration and `php >= 8.4` requirement. No external dependencies.
- **GitHub Actions CI** workflow that validates `composer.json`,
  lints every PHP file, runs the custom test suite and smoke-tests
  the CLI binary on PHP 8.4.
- **Documentation** in Persian (`README.fa.md`) and English (`README.md`)
  plus this `CHANGELOG.md` and an HTML API reference under `docs/api/`.

### Removed

- The original `jdf.php` file and its procedural API (`jdate`, `jstrftime`,
  `jmktime`, `jgetdate`, `jcheckdate`, `tr_num`, `jdate_words`,
  `gregorian_to_jalali`, `jalali_to_gregorian`) have been replaced by
  object-oriented equivalents.
- All author and reference documentation (the `http://jdf.scr.ir`
  advertising tokens `E`, `R`, `x`, `X` in `jdate()` and the author
  attribution header) have been removed.

### Notes

- The library has **zero external dependencies**. The composer.json
  requires only `php >= 8.4`; the test runner is hand-written and does
  not depend on PHPUnit, Pest or any other third-party testing framework.
