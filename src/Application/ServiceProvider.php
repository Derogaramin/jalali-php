<?php

declare(strict_types=1);

/**
 * Service provider that wires every default service of the Jalali
 * library into a {@see ContainerInterface}.
 *
 * The provider is the single source of truth for the default
 * composition: callers that want to override a service (for example,
 * inject a custom converter) can replace the corresponding factory
 * after calling `register()`.
 */

namespace Jalali\Application;

use Jalali\Container\ContainerInterface;
use Jalali\Controllers\ConversionController;
use Jalali\Controllers\DateController;
use Jalali\Controllers\FormattingController;
use Jalali\Controllers\ValidationController;
use Jalali\Converter\ConverterInterface;
use Jalali\Converter\JalaliGregorianConverter;
use Jalali\Event\EventDispatcherInterface;
use Jalali\Event\EventDispatcher;
use Jalali\Event\InMemoryAsyncQueue;
use Jalali\Event\AsyncQueueInterface;
use Jalali\Formatter\FormatterInterface;
use Jalali\Formatter\JalaliFormatter;
use Jalali\Formatter\StrftimeFormatParser;
use Jalali\Localization\NumberLocalizer;
use Jalali\Validator\DateValidator;
use Jalali\Views\ArrayView;
use Jalali\Views\DateView;
use Jalali\Views\StringView;
use Jalali\Wordifier\JalaliWordifier;
use Jalali\Wordifier\WordifierInterface;

final class ServiceProvider
{
    /**
     * Register every default service into the supplied container.
     *
     * @param ContainerInterface $container Target container.
     *
     * @return void
     */
    public function register(ContainerInterface $container): void
    {
        // Core services
        $container->set(NumberLocalizer::class, static fn() => new NumberLocalizer());
        $container->set(WordifierInterface::class, static fn() => new JalaliWordifier());
        $container->set(ConverterInterface::class, static fn() => new JalaliGregorianConverter());
        $container->set(DateValidator::class, static fn() => new DateValidator());

        // Event dispatcher + async queue. The queue is registered as a
        // standalone service but is NOT attached to the dispatcher by
        // default: events dispatch synchronously unless the caller
        // explicitly opts into deferred processing by constructing
        // `new EventDispatcher($c->get(AsyncQueueInterface::class))`.
        $container->set(AsyncQueueInterface::class, static fn() => new InMemoryAsyncQueue());
        $container->set(EventDispatcherInterface::class, static fn() => new EventDispatcher());

        // Formatters
        $container->set(JalaliFormatter::class, static fn(ContainerInterface $c) => new JalaliFormatter(
            $c->get(ConverterInterface::class),
            $c->get(WordifierInterface::class),
            $c->get(NumberLocalizer::class),
        ));
        $container->set(StrftimeFormatParser::class, static fn(ContainerInterface $c) => new StrftimeFormatParser(
            $c->get(ConverterInterface::class),
            $c->get(WordifierInterface::class),
            $c->get(NumberLocalizer::class),
        ));
        $container->set(FormatterInterface::class, static fn(ContainerInterface $c) => $c->get(JalaliFormatter::class));

        // Views
        $container->set(StringView::class, static fn(ContainerInterface $c) => new StringView(
            $c->get(FormatterInterface::class),
        ));
        $container->set(ArrayView::class, static fn(ContainerInterface $c) => new ArrayView(
            $c->get(WordifierInterface::class),
            $c->get(NumberLocalizer::class),
        ));
        $container->set(DateView::class, static fn(ContainerInterface $c) => new DateView(
            $c->get(StringView::class),
            $c->get(ArrayView::class),
        ));

        // Controllers
        $container->set(DateController::class, static fn(ContainerInterface $c) => new DateController(
            $c->get(ConverterInterface::class),
            $c->get(EventDispatcherInterface::class),
        ));
        $container->set(ConversionController::class, static fn(ContainerInterface $c) => new ConversionController(
            $c->get(ConverterInterface::class),
            $c->get(EventDispatcherInterface::class),
        ));
        $container->set(FormattingController::class, static fn(ContainerInterface $c) => new FormattingController(
            $c->get(FormatterInterface::class),
            $c->get(EventDispatcherInterface::class),
        ));
        $container->set(ValidationController::class, static fn(ContainerInterface $c) => new ValidationController(
            $c->get(DateValidator::class),
            $c->get(EventDispatcherInterface::class),
        ));
    }
}
