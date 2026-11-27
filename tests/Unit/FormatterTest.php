<?php

declare(strict_types=1);

namespace Jalali\Tests\Unit;

use Jalali\Converter\JalaliGregorianConverter;
use Jalali\Formatter\FormatToken;
use Jalali\Formatter\JalaliFormatter;
use Jalali\Formatter\StrftimeFormatParser;
use Jalali\Formatter\StrftimeToken;
use Jalali\Localization\NumberLocalizer;
use Jalali\Tests\Runner\TestCase;
use Jalali\Wordifier\JalaliWordifier;

final class FormatterTest extends TestCase
{
    private JalaliFormatter $formatter;

    private StrftimeFormatParser $strftime;

    /** Fixed timestamp for deterministic tests: 2024-08-05 14:30:00 UTC */
    private int $timestamp;

    public function setUp(): void
    {
        \date_default_timezone_set('UTC');
        $this->timestamp = \mktime(14, 30, 0, 8, 5, 2024);
        $converter = new JalaliGregorianConverter();
        $wordifier = new JalaliWordifier();
        $localizer = new NumberLocalizer();
        $this->formatter = new JalaliFormatter($converter, $wordifier, $localizer);
        $this->strftime = new StrftimeFormatParser($converter, $wordifier, $localizer);
    }

    public function tearDown(): void
    {
        \date_default_timezone_set('UTC');
    }

    public function testFormatYSlashMSlashD(): void
    {
        $out = $this->formatter->format('Y/m/d', $this->timestamp, 'Asia/Tehran', false);
        $this->assertSame('1403/05/15', $out);
    }

    public function testFormatWithPersianDigits(): void
    {
        $out = $this->formatter->format('Y/m/d', $this->timestamp, 'Asia/Tehran', true);
        $this->assertSame('۱۴۰۳/۰۵/۱۵', $out);
    }

    public function testFormatFullDate(): void
    {
        $out = $this->formatter->format('l d F Y', $this->timestamp, 'Asia/Tehran', false);
        $this->assertSame('دوشنبه 15 مرداد 1403', $out);
    }

    public function testFormatTimePadded(): void
    {
        $out = $this->formatter->format('H:i:s', $this->timestamp, 'Asia/Tehran', false);
        $this->assertSame('18:00:00', $out);
    }

    public function testFormatYearCardinal(): void
    {
        $out = $this->formatter->format('V', $this->timestamp, 'Asia/Tehran', false);
        $this->assertSame('هزار و چهارصد و سه', $out);
    }

    public function testFormatAnimalYear(): void
    {
        $out = $this->formatter->format('q', $this->timestamp, 'Asia/Tehran', false);
        $this->assertSame('نهنگ', $out);
    }

    public function testFormatLeapFlag(): void
    {
        $out = $this->formatter->format('L', $this->timestamp, 'Asia/Tehran', false);
        $this->assertSame('1', $out);
    }

    public function testFormatDayOfYear(): void
    {
        $out = $this->formatter->format('z', $this->timestamp, 'Asia/Tehran', false);
        $this->assertSame('138', $out);
    }

    public function testFormatTimestampToken(): void
    {
        $out = $this->formatter->format('U', $this->timestamp, 'Asia/Tehran', false);
        $this->assertSame((string) $this->timestamp, $out);
    }

    public function testFormatEscapeCharacter(): void
    {
        $out = $this->formatter->format('Y \\i\\s Y', $this->timestamp, 'Asia/Tehran', false);
        $this->assertSame('1403 is 1403', $out);
    }

    public function testFormatUnknownCharacterKeptAsLiteral(): void
    {
        $out = $this->formatter->format('Y#m', $this->timestamp, 'Asia/Tehran', false);
        $this->assertSame('1403#05', $out);
    }

    public function testStrftimeDate(): void
    {
        $out = $this->strftime->format('%Y-%m-%d', $this->timestamp, 'Asia/Tehran', false);
        $this->assertSame('1403-05-15', $out);
    }

    public function testStrftimeDateTime(): void
    {
        $out = $this->strftime->format('%Y-%m-%d %H:%M:%S', $this->timestamp, 'Asia/Tehran', false);
        $this->assertSame('1403-05-15 18:00:00', $out);
    }

    public function testStrftimeWeekdayMonthName(): void
    {
        $out = $this->strftime->format('%A %d %B %Y', $this->timestamp, 'Asia/Tehran', false);
        $this->assertSame('دوشنبه 15 مرداد 1403', $out);
    }

    public function testStrftimePercentLiteral(): void
    {
        $out = $this->strftime->format('%%', $this->timestamp, 'Asia/Tehran', false);
        $this->assertSame('%', $out);
    }

    public function testStrftimeNewlineAndTab(): void
    {
        $out = $this->strftime->format('a%nb%tc', $this->timestamp, 'Asia/Tehran', false);
        $this->assertSame("a\nb\tc", $out);
    }

    public function testStrftimeTimezoneOffset(): void
    {
        $out = $this->strftime->format('%z', $this->timestamp, 'Asia/Tehran', false);
        $this->assertMatchesRegularExpression('/^[+-]\d{4}$/', $out);
    }

    public function testFormatTokenFromChar(): void
    {
        $this->assertSame(FormatToken::Year4, FormatToken::fromChar('Y'));
        $this->assertSame(FormatToken::MonthNameFull, FormatToken::fromChar('F'));
        $this->assertNull(FormatToken::fromChar('#'));
    }

    public function testStrftimeTokenFromChar(): void
    {
        $this->assertSame(StrftimeToken::Year4, StrftimeToken::fromChar('Y'));
        $this->assertSame(StrftimeToken::MonthFull, StrftimeToken::fromChar('B'));
        $this->assertNull(StrftimeToken::fromChar('#'));
    }
}
