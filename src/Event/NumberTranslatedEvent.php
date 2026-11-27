<?php

declare(strict_types=1);

/**
 * Dispatched after a number has been translated between Persian and
 * ASCII digits by the {@see \Jalali\Localization\NumberLocalizer}.
 */

namespace Jalali\Event;

use Jalali\Event\AbstractEvent;
use Jalali\Localization\PersianSeparator;

final class NumberTranslatedEvent extends AbstractEvent
{
    /**
     * @param string               $input       Original string supplied to the localiser.
     * @param string               $output      Resulting string after translation.
     * @param string               $direction   Either 'to_persian' or 'to_ascii'.
     * @param PersianSeparator|string $separator Separator used during translation.
     */
    public function __construct(
        public readonly string $input,
        public readonly string $output,
        public readonly string $direction,
        public readonly PersianSeparator|string $separator,
    ) {
    }
}
