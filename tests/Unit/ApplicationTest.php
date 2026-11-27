<?php

declare(strict_types=1);

namespace Jalali\Tests\Unit;

use Jalali\Application\Application;
use Jalali\Controllers\ConversionController;
use Jalali\Controllers\DateController;
use Jalali\Controllers\FormattingController;
use Jalali\Controllers\ValidationController;
use Jalali\Converter\ConverterInterface;
use Jalali\Event\DateConvertedEvent;
use Jalali\Event\EventDispatcherInterface;
use Jalali\Facade\Jalali;
use Jalali\Formatter\JalaliFormatter;
use Jalali\Formatter\StrftimeFormatParser;
use Jalali\Localization\NumberLocalizer;
use Jalali\Tests\Runner\TestCase;
use Jalali\Validator\DateValidator;
use Jalali\Views\ArrayView;
use Jalali\Views\DateView;
use Jalali\Views\StringView;
use Jalali\Wordifier\WordifierInterface;

final class ApplicationTest extends TestCase
{
    public function testApplicationProvidesAllServices(): void
    {
        $app = new Application();
        $this->assertInstanceOf(NumberLocalizer::class, $app->numberLocalizer());
        $this->assertInstanceOf(WordifierInterface::class, $app->wordifier());
        $this->assertInstanceOf(ConverterInterface::class, $app->converter());
        $this->assertInstanceOf(DateValidator::class, $app->validator());
        $this->assertInstanceOf(EventDispatcherInterface::class, $app->dispatcher());
        $this->assertInstanceOf(JalaliFormatter::class, $app->jdateFormatter());
        $this->assertInstanceOf(StrftimeFormatParser::class, $app->jstrftimeFormatter());
        $this->assertInstanceOf(StringView::class, $app->stringView());
        $this->assertInstanceOf(ArrayView::class, $app->arrayView());
        $this->assertInstanceOf(DateView::class, $app->dateView());
        $this->assertInstanceOf(DateController::class, $app->dateController());
        $this->assertInstanceOf(ConversionController::class, $app->conversionController());
        $this->assertInstanceOf(FormattingController::class, $app->formattingController());
        $this->assertInstanceOf(ValidationController::class, $app->validationController());
    }

    public function testApplicationServicesAreSingletons(): void
    {
        $app = new Application();
        $this->assertSame($app->converter(), $app->converter());
        $this->assertSame($app->dispatcher(), $app->dispatcher());
    }

    public function testFacadeFormatProducesExpectedString(): void
    {
        Jalali::setApplication(null);
        \date_default_timezone_set('UTC');
        $ts = \mktime(14, 30, 0, 8, 5, 2024);
        $this->assertSame('1403/05/15', Jalali::format('Y/m/d', $ts, 'Asia/Tehran', false));
        $this->assertSame('۱۴۰۳/۰۵/۱۵', Jalali::format('Y/m/d', $ts, 'Asia/Tehran', true));
    }

    public function testFacadeToStrftime(): void
    {
        Jalali::setApplication(null);
        \date_default_timezone_set('UTC');
        $ts = \mktime(14, 30, 0, 8, 5, 2024);
        $this->assertSame('1403-05-15', Jalali::strftime('%Y-%m-%d', $ts, 'Asia/Tehran', false));
    }

    public function testFacadeToJalaliAndBack(): void
    {
        Jalali::setApplication(null);
        $r1 = Jalali::toJalali(2024, 8, 5);
        $this->assertSame(1403, $r1->targetYear);
        $r2 = Jalali::toGregorian(1403, 5, 15);
        $this->assertSame(2024, $r2->targetYear);
    }

    public function testFacadeValidate(): void
    {
        Jalali::setApplication(null);
        $valid = Jalali::validate(1403, 5, 15);
        $this->assertTrue($valid->valid);
        $invalid = Jalali::validate(1403, 13, 1);
        $this->assertFalse($invalid->valid);
    }

    public function testFacadeDigits(): void
    {
        Jalali::setApplication(null);
        $this->assertSame('۱۴۰۳', Jalali::toPersianDigits('1403'));
        $this->assertSame('1403', Jalali::toAsciiDigits('۱۴۰۳'));
    }

    public function testFacadeMktime(): void
    {
        Jalali::setApplication(null);
        $ts = Jalali::mktime(0, 0, 0, 5, 15, 1403, 'Asia/Tehran');
        // Verify the produced timestamp decomposes back to 1403/05/15 in Jalali.
        $jalali = Jalali::toJalali(
            (int) \date('Y', $ts),
            (int) \date('n', $ts),
            (int) \date('j', $ts),
        );
        $this->assertSame(1403, $jalali->targetYear);
        $this->assertSame(5, $jalali->targetMonth);
        $this->assertSame(15, $jalali->targetDay);
    }

    public function testFacadeGetDate(): void
    {
        Jalali::setApplication(null);
        \date_default_timezone_set('UTC');
        $ts = \mktime(14, 30, 0, 8, 5, 2024);
        $array = Jalali::getDate($ts, 'Asia/Tehran', false);
        $this->assertSame(1403, $array['year']);
        $this->assertSame(5, $array['mon']);
        $this->assertSame(15, $array['mday']);
        $this->assertSame('مرداد', $array['month']);
    }

    public function testFacadeDispatchesConversionEvent(): void
    {
        Jalali::setApplication(null);
        $app = Jalali::app();
        $called = 0;
        $app->dispatcher()->subscribe(DateConvertedEvent::class, function (DateConvertedEvent $e) use (&$called) {
            $called++;
            return $e;
        });
        Jalali::toJalali(2024, 8, 5);
        $this->assertSame(1, $called);
    }
}
