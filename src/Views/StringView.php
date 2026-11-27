<?php

declare(strict_types=1);

/**
 * Plain-string view: renders the model into a single formatted string.
 *
 * The view delegates token expansion to the formatter and is the
 * closest analogue of the legacy `jdate()` return value.
 */

namespace Jalali\Views;

use Jalali\Formatter\FormatterInterface;
use Jalali\Models\JalaliDateModel;

final readonly class StringView
{
    public function __construct(
        private FormatterInterface $formatter,
    ) {
    }

    /**
     * Render the model using the supplied format template.
     *
     * @param JalaliDateModel $model  Source model.
     * @param string          $format Format template.
     *
     * @return string
     */
    public function render(JalaliDateModel $model, string $format): string
    {
        return $this->formatter->format($format, $model->timestamp, $model->timezoneName, true);
    }
}
