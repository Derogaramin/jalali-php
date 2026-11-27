<?php

declare(strict_types=1);

/**
 * Controller responsible for formatting operations.
 *
 * The controller delegates the actual rendering to a {@see FormatterInterface}
 * implementation but routes the operation through the event dispatcher
 * so listeners can react to formatting requests.
 */

namespace Jalali\Controllers;

use Jalali\Event\DateFormattedEvent;
use Jalali\Event\EventDispatcherInterface;
use Jalali\Formatter\FormatterInterface;

final readonly class FormattingController
{
    public function __construct(
        private FormatterInterface $formatter,
        private EventDispatcherInterface $dispatcher,
    ) {
    }

    /**
     * Format a timestamp using the supplied template.
     *
     * @param string                      $format        Format template.
     * @param int|null                    $timestamp     Unix timestamp; null means now.
     * @param \DateTimeZone|string|null   $timezone      Timezone for the rendering.
     * @param bool                        $persianDigits Whether to render with Persian digits.
     *
     * @return string
     */
    public function format(
        string $format,
        ?int $timestamp = null,
        \DateTimeZone|string|null $timezone = null,
        bool $persianDigits = true,
    ): string {
        $ts = $timestamp ?? \time();
        $output = $this->formatter->format($format, $ts, $timezone, $persianDigits);

        $timezoneName = $timezone instanceof \DateTimeZone
            ? $timezone->getName()
            : (\is_string($timezone) && $timezone !== '' ? $timezone : \date_default_timezone_get());

        $this->dispatcher->dispatch(new DateFormattedEvent(
            $format,
            $ts,
            $timezoneName,
            $persianDigits,
            $output,
        ));
        return $output;
    }
}
