<?php

declare(strict_types=1);

/**
 * The four astronomical seasons of the Solar Hijri year.
 *
 * Seasons in the Jalali calendar align with month triplets:
 *  - Spring  (Bahar)    : months 1..3 (Farvardin, Ordibehesht, Khordad)
 *  - Summer  (Tabestan) : months 4..6 (Tir, Mordad, Shahrivar)
 *  - Autumn  (Paeyz)    : months 7..9 (Mehr, Aban, Azar)
 *  - Winter  (Zemestan) : months 10..12 (Dey, Bahman, Esfand)
 */

namespace Jalali\Calendar;

enum JalaliSeason: int
{
    case Spring = 1;
    case Summer = 2;
    case Autumn = 3;
    case Winter = 4;

    /**
     * Full Persian name of the season.
     *
     * @return string
     */
    public function fullName(): string
    {
        return match ($this) {
            self::Spring => 'بهار',
            self::Summer => 'تابستان',
            self::Autumn => 'پاییز',
            self::Winter => 'زمستان',
        };
    }

    /**
     * Build the season directly from a Jalali month number (1..12).
     *
     * @param int $month Jalali month.
     *
     * @return self
     */
    public static function fromMonth(int $month): self
    {
        return self::from((int) \ceil($month / 3));
    }
}
