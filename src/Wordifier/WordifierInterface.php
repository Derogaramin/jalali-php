<?php

declare(strict_types=1);

/**
 * Contract for services that translate numeric values into their Persian
 * lexical equivalents (month names, weekday names, spelled-out cardinals,
 * animal-year symbols, etc.).
 *
 * Implementations must accept a WordType and an integer and return the
 * matching Persian word, or throw on invalid input.
 */

namespace Jalali\Wordifier;

interface WordifierInterface
{
    /**
     * Convert a single (type, value) pair into its Persian word.
     *
     * @param WordType $type  Category of the word to produce.
     * @param int      $value Numeric input value.
     *
     * @return string
     *
     * @throws \Jalali\Exception\JalaliException When the value is outside
     *         the supported range for the given type.
     */
    public function word(WordType $type, int $value): string;

    /**
     * Convert a batch of (type => value) pairs in one call. The order of
     * the returned array matches the order of the input.
     *
     * @param array<WordType|int, int> $pairs Map of type to value.
     *
     * @return array<string,string> Map of type value to Persian word.
     */
    public function batch(array $pairs): array;
}
