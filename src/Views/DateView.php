<?php

declare(strict_types=1);

/**
 * Composite view: renders the model into multiple representations at
 * once and returns them keyed by representation name. Useful when a
 * controller needs to surface both a human-readable string and a
 * structured array to its caller (for example, an API endpoint that
 * embeds the formatted date alongside the underlying components).
 */

namespace Jalali\Views;

use Jalali\Models\JalaliDateModel;

final readonly class DateView
{
    public function __construct(
        private StringView $stringView,
        private ArrayView $arrayView,
    ) {
    }

    /**
     * @param JalaliDateModel $model       Source model.
     * @param string          $format      Format template for the string representation.
     * @param bool            $persianArray Whether array numeric fields use Persian digits.
     *
     * @return array{string:string, array:array<string, mixed>}
     */
    public function render(JalaliDateModel $model, string $format, bool $persianArray = false): array
    {
        return [
            'string' => $this->stringView->render($model, $format),
            'array'  => $this->arrayView->render($model, $persianArray),
        ];
    }
}
