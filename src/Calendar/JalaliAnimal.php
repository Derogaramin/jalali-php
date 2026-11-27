<?php

declare(strict_types=1);

/**
 * The twelve animals of the Persian / Central-Asian twelve-year cycle
 * traditionally associated with each Jalali year.
 *
 * The cycle is derived from the year modulo 12, with year 1 mapping to
 * the index 0 (snake) in the original library's lookup table. This enum
 * preserves that ordering so callers can use `fromYear($y)` directly
 * without re-implementing the modulo arithmetic.
 */

namespace Jalali\Calendar;

enum JalaliAnimal: int
{
    case Snake       = 0;
    case Horse       = 1;
    case Sheep       = 2;
    case Monkey      = 3;
    case Rooster     = 4;
    case Dog         = 5;
    case Pig         = 6;
    case Mouse       = 7;
    case Cow         = 8;
    case Leopard     = 9;
    case Rabbit      = 10;
    case Whale       = 11;

    /**
     * Persian name of the animal.
     *
     * @return string
     */
    public function fullName(): string
    {
        return match ($this) {
            self::Snake   => 'مار',
            self::Horse   => 'اسب',
            self::Sheep   => 'گوسفند',
            self::Monkey  => 'میمون',
            self::Rooster => 'مرغ',
            self::Dog     => 'سگ',
            self::Pig     => 'خوک',
            self::Mouse   => 'موش',
            self::Cow     => 'گاو',
            self::Leopard => 'پلنگ',
            self::Rabbit  => 'خرگوش',
            self::Whale   => 'نهنگ',
        };
    }

    /**
     * Resolve the animal associated with a given Jalali year.
     *
     * @param int $year Jalali year.
     *
     * @return self
     */
    public static function fromYear(int $year): self
    {
        return self::from($year % 12);
    }
}
