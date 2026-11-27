<?php

declare(strict_types=1);

namespace Jalali\Tests\Unit;

use Jalali\Calendar\JalaliAnimal;
use Jalali\Calendar\JalaliDate;
use Jalali\Calendar\JalaliMonth;
use Jalali\Calendar\JalaliSeason;
use Jalali\Calendar\JalaliWeekday;
use Jalali\Calendar\LeapYearChecker;
use Jalali\Exception\InvalidDateException;
use Jalali\Tests\Runner\TestCase;

final class CalendarTest extends TestCase
{
    public function testJalaliMonthEnumCasesCount(): void
    {
        $this->assertSame(12, \count(JalaliMonth::cases()));
    }

    public function testJalaliMonthFullNameAndShortName(): void
    {
        $this->assertSame('فروردین', JalaliMonth::Farvardin->fullName());
        $this->assertSame('فر', JalaliMonth::Farvardin->shortName());
        $this->assertSame('اسفند', JalaliMonth::Esfand->fullName());
        $this->assertSame('اس', JalaliMonth::Esfand->shortName());
    }

    public function testJalaliMonthDaysInMonth(): void
    {
        $this->assertSame(31, JalaliMonth::Farvardin->daysInMonth(1403));
        $this->assertSame(30, JalaliMonth::Mehr->daysInMonth(1403));
        $this->assertSame(30, JalaliMonth::Esfand->daysInMonth(1403)); // leap year
        $this->assertSame(29, JalaliMonth::Esfand->daysInMonth(1402)); // non-leap year
    }

    public function testJalaliWeekdayFromGregorianWday(): void
    {
        // Gregorian wday: 0=Sun..6=Sat. Jalali: 0=Sat..6=Fri.
        $this->assertSame(JalaliWeekday::Saturday, JalaliWeekday::fromGregorianWday(6)); // Sat
        $this->assertSame(JalaliWeekday::Sunday, JalaliWeekday::fromGregorianWday(0));   // Sun
        $this->assertSame(JalaliWeekday::Friday, JalaliWeekday::fromGregorianWday(5));   // Fri
    }

    public function testJalaliSeasonFromMonth(): void
    {
        $this->assertSame(JalaliSeason::Spring, JalaliSeason::fromMonth(1));
        $this->assertSame(JalaliSeason::Spring, JalaliSeason::fromMonth(3));
        $this->assertSame(JalaliSeason::Summer, JalaliSeason::fromMonth(6));
        $this->assertSame(JalaliSeason::Autumn, JalaliSeason::fromMonth(9));
        $this->assertSame(JalaliSeason::Winter, JalaliSeason::fromMonth(12));
    }

    public function testJalaliAnimalFromYear(): void
    {
        $this->assertSame(JalaliAnimal::Whale, JalaliAnimal::fromYear(1403));
        $this->assertSame(JalaliAnimal::Snake, JalaliAnimal::fromYear(1404));
    }

    public function testLeapYearChecker(): void
    {
        $this->assertTrue(LeapYearChecker::isLeap(1399));
        $this->assertTrue(LeapYearChecker::isLeap(1403));
        $this->assertFalse(LeapYearChecker::isLeap(1402));
        $this->assertSame(366, LeapYearChecker::daysInYear(1399));
        $this->assertSame(365, LeapYearChecker::daysInYear(1402));
    }

    public function testJalaliDateConstructsValidDate(): void
    {
        $date = new JalaliDate(1403, 5, 15);
        $this->assertSame(1403, $date->year);
        $this->assertSame(5, $date->month);
        $this->assertSame(15, $date->day);
        $this->assertSame(138, $date->dayOfYear());
        $this->assertTrue($date->isLeap());
    }

    public function testJalaliDateRejectsInvalidDay(): void
    {
        $this->assertThrows(
            InvalidDateException::class,
            static fn() => new JalaliDate(1403, 12, 31),
        );
    }

    public function testJalaliDateRejectsInvalidMonth(): void
    {
        $this->assertThrows(
            InvalidDateException::class,
            static fn() => new JalaliDate(1403, 13, 1),
        );
    }

    public function testJalaliDateRejectsNonPositiveYear(): void
    {
        $this->assertThrows(
            InvalidDateException::class,
            static fn() => new JalaliDate(0, 1, 1),
        );
    }

    public function testJalaliDateAddDays(): void
    {
        $date = new JalaliDate(1403, 5, 15);
        $plus30 = $date->addDays(30);
        $this->assertSame(1403, $plus30->year);
        $this->assertSame(6, $plus30->month);
        $this->assertSame(14, $plus30->day);
    }

    public function testJalaliDateAddDaysNegative(): void
    {
        $date = new JalaliDate(1403, 1, 1);
        $minus1 = $date->addDays(-1);
        $this->assertSame(1402, $minus1->year);
        $this->assertSame(12, $minus1->month);
        $this->assertSame(29, $minus1->day); // 1402 is non-leap
    }

    public function testJalaliDateFromDayOfYear(): void
    {
        $date = JalaliDate::fromDayOfYear(1403, 138);
        $this->assertSame(1403, $date->year);
        $this->assertSame(5, $date->month);
        $this->assertSame(15, $date->day);
    }

    public function testJalaliDateCompare(): void
    {
        $a = new JalaliDate(1403, 5, 15);
        $b = new JalaliDate(1403, 5, 16);
        $c = new JalaliDate(1403, 5, 15);
        $this->assertSame(-1, $a->compare($b));
        $this->assertSame(1, $b->compare($a));
        $this->assertSame(0, $a->compare($c));
        $this->assertTrue($a->equals($c));
        $this->assertFalse($a->equals($b));
    }

    public function testJalaliDateToString(): void
    {
        $date = new JalaliDate(1403, 5, 15);
        $this->assertSame('1403/05/15', (string) $date);
    }

    public function testJalaliDateWeekOfYear(): void
    {
        $date = new JalaliDate(1403, 1, 1);
        $week = $date->weekOfYear();
        $this->assertMatchesRegularExpression('/^\d{2}$/', $week);
    }
}
