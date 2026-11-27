<?php

declare(strict_types=1);

/**
 * Static facade over the default {@see Application} instance.
 *
 * The facade provides a thin, discoverable API for callers that need
 * quick one-liners without having to inject the application. It
 * delegates to a singleton {@see Application} so all calls share the
 * same service graph and event dispatcher.
 *
 * The facade is intentionally not the only entry point: every method
 * here is also available on the {@see Application} instance, and
 * callers that prefer explicit dependency injection should bypass
 * the facade entirely.
 */

namespace Jalali\Facade;

use Jalali\Application\Application;
use Jalali\Container\ContainerInterface;
use Jalali\Controllers\ConversionController;
use Jalali\Controllers\DateController;
use Jalali\Controllers\FormattingController;
use Jalali\Controllers\ValidationController;
use Jalali\Converter\ConversionResult;
use Jalali\Event\EventDispatcherInterface;
use Jalali\Formatter\FormatterInterface;
use Jalali\Formatter\JalaliFormatter;
use Jalali\Formatter\StrftimeFormatParser;
use Jalali\Localization\NumberLocalizer;
use Jalali\Models\JalaliDateModel;
use Jalali\Validator\ValidationResult;
use Jalali\Views\DateView;

final class Jalali
{
    private static ?Application $app = null;

    /**
     * Return the singleton application, initialising it on first call.
     *
     * @return Application
     */
    public static function app(): Application
    {
        return self::$app ??= new Application();
    }

    /**
     * Replace the singleton application. Intended for tests that want
     * to inject a custom container or service overrides.
     *
     * @param Application|null $app New application, or null to reset.
     *
     * @return void
     */
    public static function setApplication(?Application $app): void
    {
        self::$app = $app;
    }

    /**
     * Format a timestamp using the jdate-style template.
     *
     * @param string                      $format
     * @param int|null                    $timestamp
     * @param \DateTimeZone|string|null   $timezone
     * @param bool                        $persianDigits
     *
     * @return string
     */
    public static function format(
        string $format,
        ?int $timestamp = null,
        \DateTimeZone|string|null $timezone = null,
        bool $persianDigits = true,
    ): string {
        return self::app()->formattingController()->format($format, $timestamp, $timezone, $persianDigits);
    }

    /**
     * Format a timestamp using the jstrftime-style template.
     *
     * @param string                      $format
     * @param int|null                    $timestamp
     * @param \DateTimeZone|string|null   $timezone
     * @param bool                        $persianDigits
     *
     * @return string
     */
    public static function strftime(
        string $format,
        ?int $timestamp = null,
        \DateTimeZone|string|null $timezone = null,
        bool $persianDigits = true,
    ): string {
        $formatter = self::app()->jstrftimeFormatter();
        return $formatter->format($format, $timestamp ?? \time(), $timezone, $persianDigits);
    }

    /**
     * Convert a Gregorian date to its Jalali equivalent.
     *
     * @param int $gy
     * @param int $gm
     * @param int $gd
     *
     * @return ConversionResult
     */
    public static function toJalali(int $gy, int $gm, int $gd): ConversionResult
    {
        return self::app()->conversionController()->gregorianToJalali($gy, $gm, $gd);
    }

    /**
     * Convert a Jalali date to its Gregorian equivalent.
     *
     * @param int $jy
     * @param int $jm
     * @param int $jd
     *
     * @return ConversionResult
     */
    public static function toGregorian(int $jy, int $jm, int $jd): ConversionResult
    {
        return self::app()->conversionController()->jalaliToGregorian($jy, $jm, $jd);
    }

    /**
     * Validate a Jalali date triple.
     *
     * @param int $year
     * @param int $month
     * @param int $day
     *
     * @return ValidationResult
     */
    public static function validate(int $year, int $month, int $day): ValidationResult
    {
        return self::app()->validationController()->validate($year, $month, $day);
    }

    /**
     * Build a {@see JalaliDateModel} from a Unix timestamp.
     *
     * @param int                        $timestamp
     * @param \DateTimeZone|string|null  $timezone
     *
     * @return JalaliDateModel
     */
    public static function dateModel(int $timestamp, \DateTimeZone|string|null $timezone = null): JalaliDateModel
    {
        return self::app()->dateController()->fromTimestamp($timestamp, $timezone);
    }

    /**
     * Translate a string of ASCII digits to Persian digits.
     *
     * @param string $input
     *
     * @return string
     */
    public static function toPersianDigits(string $input): string
    {
        return self::app()->numberLocalizer()->toPersian($input);
    }

    /**
     * Translate a string of Persian digits back to ASCII.
     *
     * @param string $input
     *
     * @return string
     */
    public static function toAsciiDigits(string $input): string
    {
        return self::app()->numberLocalizer()->toAscii($input);
    }

    /**
     * Build a Unix timestamp for a Jalali date triple.
     *
     * @param int $hour
     * @param int $minute
     * @param int $second
     * @param int $month
     * @param int $day
     * @param int $year
     * @param \DateTimeZone|string|null $timezone
     *
     * @return int
     */
    public static function mktime(
        int $hour = 0,
        int $minute = 0,
        int $second = 0,
        int $month = 1,
        int $day = 1,
        int $year = 1300,
        \DateTimeZone|string|null $timezone = null,
    ): int {
        $previousTz = \date_default_timezone_get();
        // Default to Asia/Tehran when no timezone is supplied.
        if ($timezone === null) {
            \date_default_timezone_set('Asia/Tehran');
        } elseif ($timezone instanceof \DateTimeZone) {
            \date_default_timezone_set($timezone->getName());
        } elseif ($timezone !== 'local') {
            \date_default_timezone_set($timezone === '' ? 'Asia/Tehran' : $timezone);
        }
        try {
            $conversion = self::app()->converter()->jalaliToGregorian($year, $month, $day);
            return \mktime($hour, $minute, $second, $conversion->targetMonth, $conversion->targetDay, $conversion->targetYear);
        } finally {
            \date_default_timezone_set($previousTz);
        }
    }

    /**
     * Render a timestamp as an array matching the legacy `jgetdate()`
     * output structure.
     *
     * @param int|null                    $timestamp
     * @param \DateTimeZone|string|null   $timezone
     * @param bool                        $persian
     *
     * @return array<string, mixed>
     */
    public static function getDate(?int $timestamp = null, \DateTimeZone|string|null $timezone = null, bool $persian = false): array
    {
        $ts = $timestamp ?? \time();
        $model = self::dateModel($ts, $timezone);
        return self::app()->arrayView()->render($model, $persian);
    }
}
