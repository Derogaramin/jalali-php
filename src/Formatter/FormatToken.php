<?php

declare(strict_types=1);

/**
 * Single-character format tokens supported by the Jalali formatter.
 *
 * The cases mirror the tokens accepted by the legacy `jdate()` helper
 * with the difference that the reference-advertising tokens (`E`, `R`,
 * `x`, `X` in the original) have been removed entirely. Tokens that the
 * original library passed through to PHP's native `date()` (such as
 * `B`, `e`, `g`, `G`, `h`, `I`, `T`, `u`, `Z`) are intentionally not
 * listed here: the formatter hands them off to the native PHP formatter
 * at runtime rather than enumerating them, so adding a new passthrough
 * token requires no enum change.
 */

namespace Jalali\Formatter;

enum FormatToken: string
{
    // Day-based tokens
    case DayPadded            = 'd';
    case DayNoPad             = 'j';
    case DayCardinal          = 'J';
    case ShortWeekday         = 'D';
    case FullWeekday          = 'l';
    case IsoWeekday           = 'N';
    case WeekdayIndex         = 'w';
    case DayOfYear            = 'z';
    case DaySuffix            = 'S';
    case DaysInMonth          = 't';
    case DayOfYearPercent     = 'K';
    case DayOfYearRemainingPercent = 'k';
    case DaysRemainingInYear  = 'Q';

    // Month-based tokens
    case MonthPadded      = 'm';
    case MonthNoPad       = 'n';
    case MonthNameFull    = 'F';
    case MonthNameShort   = 'M';
    case MonthZodiac      = 'p';
    case SeasonNumber     = 'b';
    case SeasonName       = 'f';

    // Year-based tokens
    case Year4             = 'Y';
    case Year2             = 'y';
    case Century           = 'C';
    case LeapFlag          = 'L';
    case IsoYear           = 'o';
    case YearCardinal      = 'V';
    case YearShortCardinal = 'v';
    case AnimalYear        = 'q';

    // Time-based tokens
    case Hour24           = 'H';
    case Minute           = 'i';
    case Second           = 's';
    case MeridiemShort    = 'a';
    case MeridiemFull     = 'A';
    case Timestamp        = 'U';
    case WeekOfYear       = 'W';

    // Timezone / offsets
    case TimezoneOffset   = 'O';
    case TimezoneAbbr     = 'P';

    // Composite stamps
    case CompositeIso     = 'c';
    case CompositeRfc     = 'r';

    /**
     * Original character symbol used by the token.
     *
     * @return string
     */
    public function symbol(): string
    {
        return $this->value;
    }

    /**
     * Attempt to resolve a single character into a token. Returns null
     * for unknown characters so the formatter can decide whether to
     * fall back to PHP's native `date()` or to emit the character
     * literally.
     *
     * @param string $char Single character.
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
