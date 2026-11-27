<?php

declare(strict_types=1);

/**
 * Strftime-style format tokens for the Solar Hijri calendar.
 *
 * The cases mirror the `%X` placeholders accepted by the legacy
 * `jstrftime()` helper. As with {@see FormatToken}, the
 * reference-advertising tokens have been removed.
 */

namespace Jalali\Formatter;

enum StrftimeToken: string
{
    // Day
    case ShortWeekdayName  = 'a';
    case FullWeekdayName   = 'A';
    case DayPadded         = 'd';
    case DaySpacePadded    = 'e';
    case DayOfYearPadded   = 'j';
    case IsoWeekday        = 'u';
    case WeekdayIndex      = 'w';

    // Week
    case WeekOfYearFirstSunday = 'U';
    case WeekOfYearIso         = 'V';
    case WeekOfYearFirstMonday = 'W';

    // Month
    case MonthAbbr       = 'b';
    case MonthAbbrAlt    = 'h';
    case MonthFull       = 'B';
    case MonthPadded     = 'm';

    // Year
    case CenturyPadded       = 'C';
    case IsoYear2            = 'g';
    case IsoYear4            = 'G';
    case Year2               = 'y';
    case Year4               = 'Y';

    // Time
    case Hour24         = 'H';
    case Hour12         = 'I';
    case Hour12Space   = 'l';
    case Minute         = 'M';
    case MeridiemFull   = 'p';
    case MeridiemShort  = 'P';
    case CompositeTime12= 'r';
    case CompositeTime24Short = 'R';
    case Second         = 'S';
    case CompositeTime24= 'T';
    case CompositeTime12NoMer = 'X';

    // Timezone
    case TimezoneOffset = 'z';
    case TimezoneAbbr   = 'Z';

    // Composite stamps
    case CompositeStamp = 'c';
    case DateStampSlash = 'D';
    case DateStampDash  = 'F';
    case Timestamp      = 's';
    case DateStampSlash2 = 'x';

    // Miscellaneous
    case Newline  = 'n';
    case Tab      = 't';
    case Percent  = '%';

    /**
     * @return string
     */
    public function symbol(): string
    {
        return $this->value;
    }

    /**
     * @param string $char Single character following a '%' sign.
     *
     * @return self|null
     */
    public static function fromChar(string $char): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->value === $char) {
                return $case;
            }
        }
        return null;
    }
}
