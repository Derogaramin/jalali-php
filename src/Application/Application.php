<?php

declare(strict_types=1);

/**
 * Top-level application bootstrap.
 *
 * The `Application` class composes the default {@see ServiceContainer}
 * with the {@see ServiceProvider} and exposes a typed accessor for
 * every service. It is the recommended entry point for callers that
 * want a ready-to-use bundle of Jalali services without having to
 * wire each collaborator manually.
 *
 * The class is intentionally light: it does not perform any work in
 * its constructor beyond registration, deferring service
 * instantiation to the first call to `get()`.
 */

namespace Jalali\Application;

use Jalali\Container\ContainerInterface;
use Jalali\Container\ServiceContainer;
use Jalali\Controllers\ConversionController;
use Jalali\Controllers\DateController;
use Jalali\Controllers\FormattingController;
use Jalali\Controllers\ValidationController;
use Jalali\Converter\ConverterInterface;
use Jalali\Event\AsyncQueueInterface;
use Jalali\Event\EventDispatcherInterface;
use Jalali\Formatter\FormatterInterface;
use Jalali\Formatter\JalaliFormatter;
use Jalali\Formatter\StrftimeFormatParser;
use Jalali\Localization\NumberLocalizer;
use Jalali\Validator\DateValidator;
use Jalali\Views\ArrayView;
use Jalali\Views\DateView;
use Jalali\Views\StringView;
use Jalali\Wordifier\WordifierInterface;

final class Application
{
    private ContainerInterface $container;

    public function __construct(?ContainerInterface $container = null)
    {
        $this->container = $container ?? new ServiceContainer();
        (new ServiceProvider())->register($this->container);
    }

    /**
     * Expose the underlying container so callers can fetch services
     * that are not exposed via a typed accessor.
     *
     * @return ContainerInterface
     */
    public function container(): ContainerInterface
    {
        return $this->container;
    }

    /**
     * @return NumberLocalizer
     */
    public function numberLocalizer(): NumberLocalizer
    {
        return $this->container->get(NumberLocalizer::class);
    }

    /**
     * @return WordifierInterface
     */
    public function wordifier(): WordifierInterface
    {
        return $this->container->get(WordifierInterface::class);
    }

    /**
     * @return ConverterInterface
     */
    public function converter(): ConverterInterface
    {
        return $this->container->get(ConverterInterface::class);
    }

    /**
     * @return DateValidator
     */
    public function validator(): DateValidator
    {
        return $this->container->get(DateValidator::class);
    }

    /**
     * @return EventDispatcherInterface
     */
    public function dispatcher(): EventDispatcherInterface
    {
        return $this->container->get(EventDispatcherInterface::class);
    }

    /**
     * @return AsyncQueueInterface
     */
    public function queue(): AsyncQueueInterface
    {
        return $this->container->get(AsyncQueueInterface::class);
    }

    /**
     * @return JalaliFormatter
     */
    public function jdateFormatter(): JalaliFormatter
    {
        return $this->container->get(JalaliFormatter::class);
    }

    /**
     * @return StrftimeFormatParser
     */
    public function jstrftimeFormatter(): StrftimeFormatParser
    {
        return $this->container->get(StrftimeFormatParser::class);
    }

    /**
     * @return FormatterInterface
     */
    public function formatter(): FormatterInterface
    {
        return $this->container->get(FormatterInterface::class);
    }

    /**
     * @return StringView
     */
    public function stringView(): StringView
    {
        return $this->container->get(StringView::class);
    }

    /**
     * @return ArrayView
     */
    public function arrayView(): ArrayView
    {
        return $this->container->get(ArrayView::class);
    }

    /**
     * @return DateView
     */
    public function dateView(): DateView
    {
        return $this->container->get(DateView::class);
    }

    /**
     * @return DateController
     */
    public function dateController(): DateController
    {
        return $this->container->get(DateController::class);
    }

    /**
     * @return ConversionController
     */
    public function conversionController(): ConversionController
    {
        return $this->container->get(ConversionController::class);
    }

    /**
     * @return FormattingController
     */
    public function formattingController(): FormattingController
    {
        return $this->container->get(FormattingController::class);
    }

    /**
     * @return ValidationController
     */
    public function validationController(): ValidationController
    {
        return $this->container->get(ValidationController::class);
    }
}
