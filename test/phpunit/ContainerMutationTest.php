<?php

declare(strict_types=1);

namespace ArpTest\Container;

use Arp\Container\Container;
use Arp\Container\Exception\NotFoundException;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Arp\Container\Container
 */
final class ContainerMutationTest extends TestCase
{
    public function testFactoryReplacesStoredService(): void
    {
        $container = new Container();
        $stored = new \stdClass();
        $created = new \stdClass();
        $container->set('service', $stored);

        $container->setFactory('service', static fn (): object => $created);

        self::assertSame($created, $container->get('service'));
    }

    public function testStoredServiceReplacesFactoryAndCachedResult(): void
    {
        $container = new Container();
        $created = new \stdClass();
        $stored = new \stdClass();
        $container->setFactory('service', static fn (): object => $created);
        self::assertSame($created, $container->get('service'));

        $container->set('service', $stored);

        self::assertSame($stored, $container->get('service'));

        $this->expectException(NotFoundException::class);
        $container->build('service');
    }

    public function testFactoryReplacesCachedFactoryResult(): void
    {
        $container = new Container();
        $first = new \stdClass();
        $second = new \stdClass();
        $container->setFactory('service', static fn (): object => $first);
        self::assertSame($first, $container->get('service'));

        $container->setFactory('service', static fn (): object => $second);

        self::assertSame($second, $container->get('service'));
    }

    public function testStoredServiceReplacesAlias(): void
    {
        $container = new Container();
        $target = new \stdClass();
        $replacement = new \stdClass();
        $container->set('target', $target);
        $container->setAlias('service', 'target');

        $container->set('service', $replacement);

        self::assertSame($replacement, $container->get('service'));
    }

    public function testAliasReplacesStoredService(): void
    {
        $container = new Container();
        $stored = new \stdClass();
        $target = new \stdClass();
        $container->set('service', $stored);
        $container->set('target', $target);

        $container->setAlias('service', 'target');

        self::assertSame($target, $container->get('service'));
    }

    public function testRemoveDeletesEveryDefinitionForIdentifier(): void
    {
        $container = new Container();
        $container->setFactory('service', static fn (): object => new \stdClass());
        $container->get('service');

        $container->remove('service');

        self::assertFalse($container->has('service'));

        $this->expectException(NotFoundException::class);
        $container->get('service');
    }

    public function testRemoveUnknownIdentifierIsIdempotent(): void
    {
        $container = new Container();

        self::assertSame($container, $container->remove('missing'));
        self::assertFalse($container->has('missing'));
    }

    public function testSharedFactoryRetainsFactoryForBuild(): void
    {
        $container = new Container();
        $container->setFactory('service', static fn (): object => new \stdClass());

        $shared = $container->get('service');
        $built = $container->build('service');

        self::assertNotSame($shared, $built);
        self::assertSame($shared, $container->get('service'));
    }
}
