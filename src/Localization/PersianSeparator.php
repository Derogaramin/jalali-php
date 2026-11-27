<?php

declare(strict_types=1);

/**
 * Decimal separator symbols used by the localiser.
 *
 * Persian typography traditionally uses the Arabic decimal separator
 * "٫" (U+066B) and the thousands separator "٬" (U+066C), but most
 * everyday usage in Iran favours the ASCII dot and comma. This enum
 * exposes both conventions so callers can pick the one that fits the
 * visual context.
 */

namespace Jalali\Localization;

enum PersianSeparator: string
{
    /** Persian / Arabic decimal separator (U+066B). */
    case DecimalPersian = '٫';
    /** Persian / Arabic thousands separator (U+066C). */
    case ThousandsPersian = '٬';
    /** ASCII decimal point. */
    case DecimalAscii = '.';
    /** ASCII comma used as thousands separator. */
    case ThousandsAscii = ',';
}
