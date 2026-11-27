<?php

declare(strict_types=1);

/**
 * Backed enumeration mapping the ten decimal digits between the two
 * script systems supported by the library: ASCII (0..9) used by the
 * Gregorian / Latin script and the Eastern Arabic-Indic digits (۰..۹)
 * used in Persian and several other languages of the region.
 *
 * The enum centralises the digit translation tables so the localiser,
 * the wordifier and the formatter can all reference a single source of
 * truth, and so callers can iterate the mapping without having to rely
 * on parallel arrays.
 */

namespace Jalali\Localization;

enum Digit: string
{
    case ZeroAscii       = '0';
    case OneAscii        = '1';
    case TwoAscii        = '2';
    case ThreeAscii      = '3';
    case FourAscii       = '4';
    case FiveAscii       = '5';
    case SixAscii        = '6';
    case SevenAscii      = '7';
    case EightAscii      = '8';
    case NineAscii       = '9';

    case ZeroPersian     = '۰';
    case OnePersian      = '۱';
    case TwoPersian      = '۲';
    case ThreePersian    = '۳';
    case FourPersian     = '۴';
    case FivePersian     = '۵';
    case SixPersian      = '۶';
    case SevenPersian    = '۷';
    case EightPersian    = '۸';
    case NinePersian     = '۹';

    /**
     * Numeric value (0..9) of the digit regardless of script.
     *
     * @return int
     */
    public function value(): int
    {
        return match (true) {
            $this === self::ZeroAscii, $this === self::ZeroPersian    => 0,
            $this === self::OneAscii,  $this === self::OnePersian     => 1,
            $this === self::TwoAscii,  $this === self::TwoPersian     => 2,
            $this === self::ThreeAscii,$this === self::ThreePersian   => 3,
            $this === self::FourAscii, $this === self::FourPersian    => 4,
            $this === self::FiveAscii, $this === self::FivePersian    => 5,
            $this === self::SixAscii,  $this === self::SixPersian     => 6,
            $this === self::SevenAscii,$this === self::SevenPersian   => 7,
            $this === self::EightAscii,$this === self::EightPersian   => 8,
            $this === self::NineAscii, $this === self::NinePersian    => 9,
        };
    }

    /**
     * Return the Persian-script counterpart of an ASCII digit.
     *
     * @return self
     */
    public function toPersian(): self
    {
        return self::fromValue($this->value(), true);
    }

    /**
     * Return the ASCII-script counterpart of a Persian digit.
     *
     * @return self
     */
    public function toAscii(): self
    {
        return self::fromValue($this->value(), false);
    }

    /**
     * Build a Digit instance from a numeric value and a script flag.
     *
     * @param int  $value    Numeric value 0..9.
     * @param bool $persian  When true the Persian case is returned.
     *
     * @return self
     */
    public static function fromValue(int $value, bool $persian): self
    {
        return match ($value) {
            0 => $persian ? self::ZeroPersian     : self::ZeroAscii,
            1 => $persian ? self::OnePersian      : self::OneAscii,
            2 => $persian ? self::TwoPersian      : self::TwoAscii,
            3 => $persian ? self::ThreePersian    : self::ThreeAscii,
            4 => $persian ? self::FourPersian     : self::FourAscii,
            5 => $persian ? self::FivePersian     : self::FiveAscii,
            6 => $persian ? self::SixPersian      : self::SixAscii,
            7 => $persian ? self::SevenPersian    : self::SevenAscii,
            8 => $persian ? self::EightPersian    : self::EightAscii,
            9 => $persian ? self::NinePersian     : self::NineAscii,
            default => throw new \ValueError(\sprintf('Digit value must be 0..9, got %d', $value)),
        };
    }
}
