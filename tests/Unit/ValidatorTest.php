<?php

declare(strict_types=1);

namespace Jalali\Tests\Unit;

use Jalali\Exception\InvalidDateException;
use Jalali\Tests\Runner\TestCase;
use Jalali\Validator\DateValidator;
use Jalali\Validator\InvalidReason;
use Jalali\Validator\ValidationResult;

final class ValidatorTest extends TestCase
{
    private DateValidator $validator;

    public function setUp(): void
    {
        $this->validator = new DateValidator();
    }

    public function testValidDate(): void
    {
        $r = $this->validator->validate(1403, 5, 15);
        $this->assertTrue($r->valid);
        $this->assertNull($r->reason);
    }

    public function testValidLeapYearEsfand30(): void
    {
        $r = $this->validator->validate(1403, 12, 30);
        $this->assertTrue($r->valid);
    }

    public function testInvalidEsfand30NonLeap(): void
    {
        $r = $this->validator->validate(1402, 12, 30);
        $this->assertFalse($r->valid);
        $this->assertSame(InvalidReason::DayExceedsMaximum, $r->reason);
        $this->assertSame(29, $r->maxDay);
    }

    public function testInvalidMonth(): void
    {
        $r = $this->validator->validate(1403, 13, 1);
        $this->assertFalse($r->valid);
        $this->assertSame(InvalidReason::MonthOutOfRange, $r->reason);
    }

    public function testInvalidYear(): void
    {
        $r = $this->validator->validate(0, 1, 1);
        $this->assertFalse($r->valid);
        $this->assertSame(InvalidReason::YearNotPositive, $r->reason);
    }

    public function testInvalidDayBelowMinimum(): void
    {
        $r = $this->validator->validate(1403, 5, 0);
        $this->assertFalse($r->valid);
        $this->assertSame(InvalidReason::DayBelowMinimum, $r->reason);
    }

    public function testIsValidShortcut(): void
    {
        $this->assertTrue($this->validator->isValid(1403, 5, 15));
        $this->assertFalse($this->validator->isValid(1403, 13, 1));
    }

    public function testEnsureValidThrowsOnInvalid(): void
    {
        $this->assertThrows(
            InvalidDateException::class,
            fn() => $this->validator->ensureValid(1403, 13, 1),
        );
    }

    public function testEnsureValidDoesNotThrowOnValid(): void
    {
        $this->validator->ensureValid(1403, 5, 15);
        $this->assertTrue(true); // reached without exception
    }

    public function testMaxDayForMonth(): void
    {
        $this->assertSame(31, $this->validator->maxDay(1403, 1));
        $this->assertSame(30, $this->validator->maxDay(1403, 7));
        $this->assertSame(30, $this->validator->maxDay(1403, 12)); // leap
        $this->assertSame(29, $this->validator->maxDay(1402, 12)); // non-leap
        $this->assertNull($this->validator->maxDay(1403, 13));
    }

    public function testValidationResultToString(): void
    {
        $valid = ValidationResult::valid(1403, 5, 15);
        $this->assertMatchesRegularExpression('/^Valid Jalali date/', $valid->toString());

        $invalid = ValidationResult::invalid(1403, 13, 1, InvalidReason::MonthOutOfRange);
        $this->assertMatchesRegularExpression('/^Invalid Jalali date/', $invalid->toString());
    }

    public function testInvalidReasonDescription(): void
    {
        $this->assertSame('year must be greater than zero', InvalidReason::YearNotPositive->description());
        $this->assertSame('month must be between 1 and 12', InvalidReason::MonthOutOfRange->description());
    }
}
