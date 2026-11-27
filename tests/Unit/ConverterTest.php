<?php

declare(strict_types=1);

namespace Jalali\Tests\Unit;

use Jalali\Converter\ConversionResult;
use Jalali\Converter\ConverterInterface;
use Jalali\Converter\JalaliGregorianConverter;
use Jalali\Exception\ConversionException;
use Jalali\Tests\Runner\TestCase;

final class ConverterTest extends TestCase
{
    private ConverterInterface $converter;

    public function setUp(): void
    {
        $this->converter = new JalaliGregorianConverter();
    }

    public function testGregorianToJalaliNowruz2020(): void
    {
        $r = $this->converter->gregorianToJalali(2020, 3, 20);
        $this->assertSame(1399, $r->targetYear);
        $this->assertSame(1, $r->targetMonth);
        $this->assertSame(1, $r->targetDay);
    }

    public function testJalaliToGregorianNowruz1399(): void
    {
        $r = $this->converter->jalaliToGregorian(1399, 1, 1);
        $this->assertSame(2020, $r->targetYear);
        $this->assertSame(3, $r->targetMonth);
        $this->assertSame(20, $r->targetDay);
    }

    public function testGregorianToJalaliAug5th2024(): void
    {
        $r = $this->converter->gregorianToJalali(2024, 8, 5);
        $this->assertSame(1403, $r->targetYear);
        $this->assertSame(5, $r->targetMonth);
        $this->assertSame(15, $r->targetDay);
    }

    public function testJalaliToGregorianMordad15th1403(): void
    {
        $r = $this->converter->jalaliToGregorian(1403, 5, 15);
        $this->assertSame(2024, $r->targetYear);
        $this->assertSame(8, $r->targetMonth);
        $this->assertSame(5, $r->targetDay);
    }

    public function testRoundTripPreservesDate(): void
    {
        $gy = 1979; $gm = 2; $gd = 11;
        $r1 = $this->converter->gregorianToJalali($gy, $gm, $gd);
        $r2 = $this->converter->jalaliToGregorian($r1->targetYear, $r1->targetMonth, $r1->targetDay);
        $this->assertSame($gy, $r2->targetYear);
        $this->assertSame($gm, $r2->targetMonth);
        $this->assertSame($gd, $r2->targetDay);
    }

    public function testGregorianToJalaliLeapYearFeb29(): void
    {
        // 2000-02-29 should map to 1378/12/10
        $r = $this->converter->gregorianToJalali(2000, 2, 29);
        $this->assertSame(1378, $r->targetYear);
        $this->assertSame(12, $r->targetMonth);
        $this->assertSame(10, $r->targetDay);
    }

    public function testConversionResultToString(): void
    {
        $r = new ConversionResult(2024, 8, 5, 1403, 5, 15, 'to_jalali');
        $this->assertSame('1403/05/15', $r->toString('/'));
        $this->assertSame('1403-05-15', $r->toString('-'));
    }

    public function testConversionResultSourceAndTargetArrays(): void
    {
        $r = new ConversionResult(2024, 8, 5, 1403, 5, 15, 'to_jalali');
        $this->assertSame([2024, 8, 5], $r->source());
        $this->assertSame([1403, 5, 15], $r->target());
    }

    public function testConverterRejectsInvalidGregorianMonth(): void
    {
        $this->assertThrows(
            ConversionException::class,
            fn() => $this->converter->gregorianToJalali(2024, 13, 1),
        );
    }

    public function testConverterRejectsInvalidJalaliMonth(): void
    {
        $this->assertThrows(
            ConversionException::class,
            fn() => $this->converter->jalaliToGregorian(1403, 13, 1),
        );
    }

    public function testConversionResultDirection(): void
    {
        $r1 = $this->converter->gregorianToJalali(2024, 8, 5);
        $this->assertSame('to_jalali', $r1->direction);
        $r2 = $this->converter->jalaliToGregorian(1403, 5, 15);
        $this->assertSame('to_gregorian', $r2->direction);
    }
}
