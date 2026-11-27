<?php

declare(strict_types=1);

namespace Jalali\Tests\Unit;

use Jalali\Event\DateConvertedEvent;
use Jalali\Event\EventDispatcher;
use Jalali\Event\InMemoryAsyncQueue;
use Jalali\Event\ListenerPriority;
use Jalali\Tests\Runner\TestCase;

final class EventDispatcherTest extends TestCase
{
    public function testDispatchCallsListener(): void
    {
        $d = new EventDispatcher();
        $called = 0;
        $d->subscribe(DateConvertedEvent::class, function (DateConvertedEvent $e) use (&$called) {
            $called++;
            return $e;
        });
        $d->dispatch(new DateConvertedEvent(2024, 8, 5, 1403, 5, 15, 'to_jalali'));
        $this->assertSame(1, $called);
    }

    public function testDispatchReturnsEventFromListener(): void
    {
        $d = new EventDispatcher();
        $d->subscribe(DateConvertedEvent::class, fn(DateConvertedEvent $e) => $e);
        $event = new DateConvertedEvent(2024, 8, 5, 1403, 5, 15, 'to_jalali');
        $returned = $d->dispatch($event);
        $this->assertSame($event, $returned);
    }

    public function testListenerPriorityOrdering(): void
    {
        $d = new EventDispatcher();
        $calls = [];
        $d->subscribe(DateConvertedEvent::class, function (DateConvertedEvent $e) use (&$calls) {
            $calls[] = 'normal';
            return $e;
        }, ListenerPriority::Normal);
        $d->subscribe(DateConvertedEvent::class, function (DateConvertedEvent $e) use (&$calls) {
            $calls[] = 'high';
            return $e;
        }, ListenerPriority::High);
        $d->subscribe(DateConvertedEvent::class, function (DateConvertedEvent $e) use (&$calls) {
            $calls[] = 'highest';
            return $e;
        }, ListenerPriority::Highest);
        $d->dispatch(new DateConvertedEvent(2024, 8, 5, 1403, 5, 15, 'to_jalali'));
        $this->assertSame(['highest', 'high', 'normal'], $calls);
    }

    public function testStopPropagation(): void
    {
        $d = new EventDispatcher();
        $bCalled = false;
        $d->subscribe(DateConvertedEvent::class, function (DateConvertedEvent $e) {
            $e->stopPropagation();
            return $e;
        }, ListenerPriority::High);
        $d->subscribe(DateConvertedEvent::class, function (DateConvertedEvent $e) use (&$bCalled) {
            $bCalled = true;
            return $e;
        }, ListenerPriority::Normal);
        $d->dispatch(new DateConvertedEvent(2024, 8, 5, 1403, 5, 15, 'to_jalali'));
        $this->assertFalse($bCalled);
    }

    public function testListenerCount(): void
    {
        $d = new EventDispatcher();
        $d->subscribe(DateConvertedEvent::class, fn(DateConvertedEvent $e) => $e);
        $d->subscribe(DateConvertedEvent::class, fn(DateConvertedEvent $e) => $e);
        $this->assertSame(2, $d->listenerCount(DateConvertedEvent::class));
        $this->assertSame(0, $d->listenerCount('Unknown\\Event'));
    }

    public function testAsyncQueueDefersDispatch(): void
    {
        $queue = new InMemoryAsyncQueue();
        $d = new EventDispatcher($queue);
        $called = 0;
        $d->subscribe(DateConvertedEvent::class, function (DateConvertedEvent $e) use (&$called) {
            $called++;
            return $e;
        });
        $d->dispatch(new DateConvertedEvent(2024, 8, 5, 1403, 5, 15, 'to_jalali'));
        $this->assertSame(0, $called, 'listener should not be called when queueable');
        $this->assertSame(1, $queue->pending());

        $drained = $queue->drain($d);
        $this->assertSame(1, $drained);
        $this->assertSame(1, $called);
        $this->assertSame(0, $queue->pending());
    }

    public function testEventNameMatchesClassName(): void
    {
        $event = new DateConvertedEvent(2024, 8, 5, 1403, 5, 15, 'to_jalali');
        $this->assertSame(DateConvertedEvent::class, $event->name());
    }

    public function testEventSourceAndTargetArrays(): void
    {
        $event = new DateConvertedEvent(2024, 8, 5, 1403, 5, 15, 'to_jalali');
        $this->assertSame([2024, 8, 5], $event->source());
        $this->assertSame([1403, 5, 15], $event->target());
    }
}
