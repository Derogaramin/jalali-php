<?php

declare(strict_types=1);

/**
 * Bidirectional translator between ASCII (0..9) and Persian (۰..۹) digits.
 *
 * The class replaces the original library's free-standing `tr_num()`
 * function with a stateless, dependency-free service. It supports:
 *
 *  - ASCII → Persian translation
 *  - Persian → ASCII translation
 *  - Custom decimal separator substitution
 *
 * The translator is safe to use on any string: non-digit characters are
 * preserved unchanged, so callers can safely pipe whole formatted date
 * strings through it.
 */

namespace Jalali\Localization;

final class NumberLocalizer
{
    /**
     * Lookup table used internally. The arrays are intentionally kept
     * side-by-side so the cost of every replacement is a single
     * `str_replace` call over a fixed-size map.
     */
    private const array ASCII_DIGITS = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '.'];
    private const array PERSIAN_DIGITS = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٫'];

    /**
     * Translate every ASCII digit of the input to its Persian counterpart.
     *
     * @param string               $input          Subject of the translation.
     * @param PersianSeparator|string $decimalSep Separator that should
     *                                             replace the ASCII dot. The
     *                                             default is the Persian
     *                                             decimal separator U+066B.
     *
     * @return string
     */
    public function toPersian(string $input, PersianSeparator|string $decimalSep = PersianSeparator::DecimalPersian): string
    {
        $sep = $decimalSep instanceof PersianSeparator ? $decimalSep->value : $decimalSep;
        $persianDigits = self::PERSIAN_DIGITS;
        $persianDigits[10] = $sep;
        return \str_replace(self::ASCII_DIGITS, $persianDigits, $input);
    }

    /**
     * Translate every Persian digit of the input back to ASCII.
     *
     * The decimal separator stored in the input is not assumed to be a
     * specific character: any of the Persian separators defined in
     * {@see PersianSeparator} is mapped back to the ASCII dot.
     *
     * @param string $input Subject of the translation.
     *
     * @return string
     */
    public function toAscii(string $input): string
    {
        // First normalise both Persian separators to the ASCII dot.
        $normalised = \str_replace(
            [PersianSeparator::DecimalPersian->value, PersianSeparator::ThousandsPersian->value],
            '.',
            $input,
        );
        return \str_replace(self::PERSIAN_DIGITS, self::ASCII_DIGITS, $normalised);
    }

    /**
     * Convenience wrapper that runs {@see toPersian()} when the requested
     * direction equals "fa" and {@see toAscii()} otherwise. This matches
     * the signature of the original `tr_num($str, $mod, $mf)` helper.
     *
     * @param string               $input     Subject of the translation.
     * @param string               $direction Either "fa" (to Persian) or
     *                                        any other value (to ASCII).
     * @param PersianSeparator|string $decimalSep Separator to use when
     *                                             translating to Persian.
     *
     * @return string
     */
    public function translate(string $input, string $direction = 'fa', PersianSeparator|string $decimalSep = PersianSeparator::DecimalPersian): string
    {
        return $direction === 'fa'
            ? $this->toPersian($input, $decimalSep)
            : $this->toAscii($input);
    }

    /**
     * Translate a single integer value to its Persian representation.
     *
     * @param int $value Integer to translate.
     *
     * @return string
     */
    public function formatInt(int $value): string
    {
        return $this->toPersian((string) $value, PersianSeparator::DecimalPersian);
    }
}
