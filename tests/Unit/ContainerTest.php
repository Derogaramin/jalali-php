<?php

declare(strict_types=1);

namespace Jalali\Tests\Unit;

use Jalali\Container\ServiceContainer;
use Jalali\Exception\JalaliException;
use Jalali\Tests\Runner\TestCase;

final class ContainerTest extends TestCase
{
    public function testSetAndGetFactory(): void
    {
        $c = new ServiceContainer();
        $c->set('answer', fn() => 42);
        $this->assertSame(42, $c->get('answer'));
    }

    public function testFactoryCachedAsSingleton(): void
    {
        $c = new ServiceContainer();
        $calls = 0;
        $c->set('counter', function () use (&$calls) {
            $calls++;
            return $calls;
        });
        $this->assertSame(1, $c->get('counter'));
        $this->assertSame(1, $c->get('counter'));
        $this->assertSame(1, $calls);
    }

    public function testInstanceStoredVerbatim(): void
    {
        $c = new ServiceContainer();
        $obj = new \stdClass();
        $c->instance('fixed', $obj);
        $this->assertSame($obj, $c->get('fixed'));
    }

    public function testHasReturnsTrueForKnownIds(): void
    {
        $c = new ServiceContainer();
        $c->set('a', fn() => 1);
        $c->instance('b', 2);
        $this->assertTrue($c->has('a'));
        $this->assertTrue($c->has('b'));
        $this->assertFalse($c->has('c'));
    }

    public function testGetUnknownThrows(): void
    {
        $c = new ServiceContainer();
        $this->assertThrows(
            JalaliException::class,
            fn() => $c->get('missing'),
        );
    }

    public function testIdsListsAllRegistered(): void
    {
        $c = new ServiceContainer();
        $c->set('a', fn() => 1);
        $c->instance('b', 2);
        $ids = $c->ids();
        $this->assertContains('a', $ids);
        $this->assertContains('b', $ids);
    }

    public function testFactoryCanReceiveContainer(): void
    {
        $c = new ServiceContainer();
        $c->set('base', fn() => 10);
        $c->set('derived', fn(ServiceContainer $c) => $c->get('base') * 2);
        $this->assertSame(20, $c->get('derived'));
    }
}
