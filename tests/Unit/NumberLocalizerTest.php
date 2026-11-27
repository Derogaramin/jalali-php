<?php

declare(strict_types=1);

namespace Jalali\Tests\Unit;

use Jalali\Localization\Digit;
use Jalali\Localization\NumberLocalizer;
use Jalali\Localization\PersianSeparator;
use Jalali\Tests\Runner\TestCase;

final class NumberLocalizerTest extends TestCase
{
    private NumberLocalizer $localizer;

    public function setUp(): void
    {
        $this->localizer = new NumberLocalizer();
    }

    public function testToPersianTranslatesAsciiDigits(): void
    {
        $this->assertSame('۱۴۰۳', $this->localizer->toPersian('1403'));
        $this->assertSame('۱۲۳/۰۵/۱۵', $this->localizer->toPersian('123/05/15'));
    }

    public function testToPersianUsesPersianDecimalSeparatorByDefault(): void
    {
        $this->assertSame('۱۲۳٫۴۵', $this->localizer->toPersian('123.45'));
    }

    public function testToPersianWithCustomSeparator(): void
    {
        $this->assertSame('۱۲۳.۴۵', $this->localizer->toPersian('123.45', PersianSeparator::DecimalAscii));
        $this->assertSame('۱۲۳.۴۵', $this->localizer->toPersian('123.45', '.'));
    }

    public function testToAsciiTranslatesPersianDigits(): void
    {
        $this->assertSame('1403', $this->localizer->toAscii('۱۴۰۳'));
        $this->assertSame('123.45', $this->localizer->toAscii('۱۲۳٫۴۵'));
    }

    public function testTranslateWithFaDirection(): void
    {
        $this->assertSame('۱۴۰۳', $this->localizer->translate('1403', 'fa'));
    }

    public function testTranslateWithEnDirection(): void
    {
        $this->assertSame('1403', $this->localizer->translate('۱۴۰۳', 'en'));
    }

    public function testFormatInt(): void
    {
        $this->assertSame('۱۴۰۳', $this->localizer->formatInt(1403));
    }

    public function testDigitEnumFromValuePersian(): void
    {
        $this->assertSame(Digit::ZeroPersian, Digit::fromValue(0, true));
        $this->assertSame(Digit::NinePersian, Digit::fromValue(9, true));
    }

    public function testDigitEnumFromValueAscii(): void
    {
        $this->assertSame(Digit::ZeroAscii, Digit::fromValue(0, false));
        $this->assertSame(Digit::NineAscii, Digit::fromValue(9, false));
    }

    public function testDigitEnumToPersianToAscii(): void
    {
        $five = Digit::FiveAscii;
        $this->assertSame(Digit::FivePersian, $five->toPersian());
        $this->assertSame(Digit::FiveAscii, $five->toAscii());
    }

    public function testDigitEnumValue(): void
    {
        $this->assertSame(5, Digit::FiveAscii->value());
        $this->assertSame(5, Digit::FivePersian->value());
    }

    public function testRoundTripPreservesString(): void
    {
        $original = '1403/05/15';
        $persian = $this->localizer->toPersian($original);
        $back = $this->localizer->toAscii($persian);
        $this->assertSame($original, $back);
    }
}
