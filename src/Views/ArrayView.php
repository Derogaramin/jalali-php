<?php

declare(strict_types=1);

/**
 * Array view: renders the model into an associative array matching
 * the structure returned by the legacy `jgetdate()` helper.
 *
 * Keys: seconds, minutes, hours, mday, wday, mon, year, yday,
 * weekday, month and a numeric 0 index holding the timestamp.
 */

namespace Jalali\Views;

use Jalali\Localization\NumberLocalizer;
use Jalali\Localization\PersianSeparator;
use Jalali\Models\JalaliDateModel;
use Jalali\Wordifier\WordType;
use Jalali\Wordifier\WordifierInterface;

final readonly class ArrayView
{
    public function __construct(
        private WordifierInterface $wordifier,
        private NumberLocalizer $numberLocalizer,
    ) {
    }

    /**
     * Render the model into an array suitable for serialization or
     * programmatic consumption.
     *
     * @param JalaliDateModel $model   Source model.
     * @param bool            $persian Whether to translate numeric fields to Persian digits.
     *
     * @return array<string, mixed>
     */
    public function render(JalaliDateModel $model, bool $persian = false): array
    {
        $weekdayName = $this->wordifier->word(WordType::Weekday, $model->weekday);
        $monthName   = $this->wordifier->word(WordType::Month, $model->month);

        $data = [
            'seconds' => $model->second,
            'minutes' => $model->minute,
            'hours'   => $model->hour,
            'mday'    => $model->day,
            'wday'    => $model->weekday,
            'mon'     => $model->month,
            'year'    => $model->year,
            'yday'    => $model->dayOfYear,
            'weekday' => $weekdayName,
            'month'   => $monthName,
            0         => $model->timestamp,
        ];

        if ($persian) {
            foreach (['seconds', 'minutes', 'hours', 'mday', 'wday', 'mon', 'year', 'yday', 0] as $key) {
                if (\is_int($data[$key])) {
                    $data[$key] = $this->numberLocalizer->toPersian((string) $data[$key], PersianSeparator::DecimalPersian);
                }
            }
        }
        return $data;
    }
}
