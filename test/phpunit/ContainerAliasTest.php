<?php

declare(strict_types=1);

namespace ArpTest\Container;

use Arp\Container\Container;
use Arp\Container\Exception\CircularDependencyException;
use Arp\Container\Exception\ContainerException;
use Arp\Container\Exception\InvalidArgumentException;
use Arp\Container\Exception\NotFoundException;
use Arp\Container\Registry\ContainerRegistry;
use Arp\Container\Registry\Registry;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Arp\Container\Container
 */
final class ContainerAliasTest extends TestCase
{
    public function testResolvesChainedAliases(): void
    {
        $container = new Container();
        $service = new \stdClass();

        $container->set('service', $service);
        $container->setAlias('first-alias', 'service');
        $container->setAlias('second-alias', 'first-alias');

        self::assertTrue($container->has('second-alias'));
        self::assertSame($service, $container->get('second-alias'));
    }

    public function testAliasRejectsUnregisteredClass(): void
    {
        $container = new Container();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            "Unable to configure alias 'service' for unknown service 'stdClass'",
        );
        $container->setAlias('service', \stdClass::class);
    }

    public function testDuplicateAliasReplacesItsTarget(): void
    {
        $container = new Container();
        $first = new \stdClass();
        $second = new \stdClass();

        $container->set('first', $first);
        $container->set('second', $second);
        $container->setAlias('alias', 'first');
        $container->setAlias('alias', 'second');

        self::assertSame($second, $container->get('alias'));
    }

    public function testRejectsCircularAliasReplacement(): void
    {
        $container = new Container();
        $container->set('service', new \stdClass());
        $container->setAlias('first-alias', 'service');
        $container->setAlias('second-alias', 'first-alias');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            "Unable to configure circular alias 'first-alias'. "
            . 'The alias graph includes first-alias,second-alias,first-alias',
        );

        $container->setAlias('first-alias', 'second-alias');
    }

    public function testAliasBecomesUnavailableWhenTargetIsRemovedAndRecoversWhenReadded(): void
    {
        $container = new Container();
        $service = new \stdClass();
        $container->set('service', $service);
        $container->setAlias('alias', 'service');

        $container->remove('service');

        self::assertFalse($container->has('alias'));

        try {
            $container->get('alias');
            self::fail('Expected an alias with a removed target to be missing.');
        } catch (NotFoundException) {
        }

        $container->set('service', $service);

        self::assertTrue($container->has('alias'));
        self::assertSame($service, $container->get('alias'));
    }

    public function testRemoveDeletesAliasWithoutDeletingTarget(): void
    {
        $container = new Container();
        $service = new \stdClass();
        $container->set('service', $service);
        $container->setAlias('alias', 'service');

        $container->remove('alias');

        self::assertFalse($container->has('alias'));
        self::assertTrue($container->has('service'));
        self::assertSame($service, $container->get('service'));
    }

    public function testMalformedInjectedAliasCycleFailsDeterministically(): void
    {
        $aliases = new Registry();
        $aliases->set('first-alias', 'second-alias');
        $aliases->set('second-alias', 'first-alias');
        $container = new Container(containerRegistry: new ContainerRegistry(aliases: $aliases));

        self::assertTrue($container->has('first-alias'));

        $this->expectException(CircularDependencyException::class);
        $this->expectExceptionMessage(
            "A circular alias dependency has been detected for alias 'first-alias'. "
            . 'The alias graph includes first-alias,second-alias,first-alias',
        );

        $container->get('first-alias');
    }

    public function testMalformedInjectedAliasTargetFailsAsContainerError(): void
    {
        $aliases = new Registry();
        $aliases->set('alias', 123);
        $container = new Container(containerRegistry: new ContainerRegistry(aliases: $aliases));

        self::assertTrue($container->has('alias'));

        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage("Alias 'alias' has an invalid target definition");

        $container->get('alias');
    }
}
