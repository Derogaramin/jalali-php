<?php

declare(strict_types=1);

namespace Jalali\Tests\Unit;

use Jalali\Tests\Runner\TestCase;
use Jalali\Wordifier\JalaliWordifier;
use Jalali\Wordifier\WordType;

final class WordifierTest extends TestCase
{
    private JalaliWordifier $wordifier;

    public function setUp(): void
    {
        $this->wordifier = new JalaliWordifier();
    }

    public function testMonthName(): void
    {
        $this->assertSame('فروردین', $this->wordifier->word(WordType::Month, 1));
        $this->assertSame('اسفند', $this->wordifier->word(WordType::Month, 12));
        $this->assertSame('مرداد', $this->wordifier->word(WordType::Month, 5));
    }

    public function testMonthShort(): void
    {
        $this->assertSame('فر', $this->wordifier->word(WordType::MonthShort, 1));
        $this->assertSame('مه', $this->wordifier->word(WordType::MonthShort, 7));
    }

    public function testMonthZodiac(): void
    {
        $this->assertSame('حمل', $this->wordifier->word(WordType::MonthZodiac, 1));
        $this->assertSame('حوت', $this->wordifier->word(WordType::MonthZodiac, 12));
    }

    public function testWeekdayName(): void
    {
        $this->assertSame('شنبه', $this->wordifier->word(WordType::Weekday, 0));
        $this->assertSame('جمعه', $this->wordifier->word(WordType::Weekday, 6));
    }

    public function testWeekdayShort(): void
    {
        $this->assertSame('ش', $this->wordifier->word(WordType::WeekdayShort, 0));
        $this->assertSame('ج', $this->wordifier->word(WordType::WeekdayShort, 6));
    }

    public function testAnimalYear(): void
    {
        $this->assertSame('نهنگ', $this->wordifier->word(WordType::AnimalYear, 1403));
    }

    public function testSeason(): void
    {
        $this->assertSame('بهار', $this->wordifier->word(WordType::Season, 1));
        $this->assertSame('تابستان', $this->wordifier->word(WordType::Season, 5));
        $this->assertSame('پاییز', $this->wordifier->word(WordType::Season, 8));
        $this->assertSame('زمستان', $this->wordifier->word(WordType::Season, 11));
    }

    public function testDayCardinal(): void
    {
        $this->assertSame('یک', $this->wordifier->word(WordType::Day, 1));
        $this->assertSame('پانزده', $this->wordifier->word(WordType::Day, 15));
        $this->assertSame('سی و یک', $this->wordifier->word(WordType::Day, 31));
    }

    public function testYearCardinalFourDigits(): void
    {
        $this->assertSame('هزار و چهارصد و سه', $this->wordifier->word(WordType::YearCardinal, 1403));
        $this->assertSame('هزار و سیصد و نود و نه', $this->wordifier->word(WordType::YearCardinal, 1399));
        $this->assertSame('هزار و دویست و پنجاه و هشت', $this->wordifier->word(WordType::YearCardinal, 1258));
    }

    public function testYearCardinalTwoDigits(): void
    {
        $this->assertSame('سه', $this->wordifier->word(WordType::YearCardinal, 3));
        $this->assertSame('پانزده', $this->wordifier->word(WordType::YearCardinal, 15));
        $this->assertSame('نود و نه', $this->wordifier->word(WordType::YearCardinal, 99));
    }

    public function testYearCardinalZero(): void
    {
        $this->assertSame('صفر', $this->wordifier->word(WordType::YearCardinal, 0));
    }

    public function testYearCardinal2000(): void
    {
        $this->assertSame('دوهزار', $this->wordifier->word(WordType::YearCardinal, 2000));
    }

    public function testBatch(): void
    {
        $result = $this->wordifier->batch([
            'mm' => 5,
            'rh' => 0,
            'rr' => 15,
        ]);
        $this->assertSame('مرداد', $result['mm']);
        $this->assertSame('شنبه', $result['rh']);
        $this->assertSame('پانزده', $result['rr']);
    }
}
