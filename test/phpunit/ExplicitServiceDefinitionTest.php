<?php

declare(strict_types=1);

namespace ArpTest\Container;

use Arp\Container\Container;
use Arp\Container\Factory\ObjectFactory;
use Arp\Container\Factory\ServiceFactoryInterface;
use Arp\Container\Provider\ConfigServiceProvider;
use ArpTest\Container\Fixture\ExplicitService;
use ArpTest\Container\Fixture\RecordingServiceFactory;
use Mockery\Adapter\Phpunit\MockeryTestCase;

/**
 * @covers \Arp\Container\Container
 */
final class ExplicitServiceDefinitionTest extends MockeryTestCase
{
    protected function setUp(): void
    {
        RecordingServiceFactory::reset();
    }

    public function testSetRegistersAnFqcnIdentifier(): void
    {
        $container = new Container();
        $service = new ExplicitService();

        $container->set(ExplicitService::class, $service);

        self::assertTrue($container->has(ExplicitService::class));
        self::assertSame($service, $container->get(ExplicitService::class));
    }

    public function testFactoryObjectForFqcnPreservesSharedGetAndFreshBuild(): void
    {
        $container = new Container();
        $shared = new ExplicitService();
        $firstBuild = new ExplicitService();
        $secondBuild = new ExplicitService();
        $options = ['mode' => 'preview'];
        $factory = \Mockery::mock(ServiceFactoryInterface::class);

        $factory->expects('__invoke')
            ->once()
            ->with($container, ExplicitService::class, null)
            ->andReturn($shared);
        $factory->expects('__invoke')
            ->twice()
            ->with($container, ExplicitService::class, $options)
            ->andReturn($firstBuild, $secondBuild);

        $container->setFactory(ExplicitService::class, $factory);

        self::assertTrue($container->has(ExplicitService::class));
        self::assertSame($shared, $container->get(ExplicitService::class));
        self::assertSame($shared, $container->get(ExplicitService::class));
        self::assertSame($firstBuild, $container->build(ExplicitService::class, $options));
        self::assertSame($secondBuild, $container->build(ExplicitService::class, $options));
    }

    public function testFactoryClassForFqcnPreservesFactoryCachingNamesAndOptions(): void
    {
        $container = new Container();
        $options = ['mode' => 'preview'];

        $container->setFactoryClass(
            ExplicitService::class,
            RecordingServiceFactory::class,
            'create',
        );

        $shared = $container->get(ExplicitService::class);
        $firstBuild = $container->build(ExplicitService::class, $options);
        $secondBuild = $container->build(ExplicitService::class, $options);

        self::assertTrue($container->has(ExplicitService::class));
        self::assertSame($shared, $container->get(ExplicitService::class));
        self::assertNotSame($shared, $firstBuild);
        self::assertNotSame($firstBuild, $secondBuild);
        self::assertSame(1, RecordingServiceFactory::$instances);
        self::assertSame(
            [
                [$container, ExplicitService::class, null],
                [$container, ExplicitService::class, $options],
                [$container, ExplicitService::class, $options],
            ],
            RecordingServiceFactory::$invocations,
        );
    }

    public function testConfigProviderPreservesFactoryClassDefinition(): void
    {
        $container = new Container(new ConfigServiceProvider([
            ConfigServiceProvider::FACTORIES => [
                ExplicitService::class => RecordingServiceFactory::class,
            ],
        ]));

        $service = $container->get(ExplicitService::class);

        self::assertInstanceOf(ExplicitService::class, $service);
        self::assertSame(1, RecordingServiceFactory::$instances);
        self::assertSame(
            [[$container, ExplicitService::class, null]],
            RecordingServiceFactory::$invocations,
        );
    }

    public function testObjectFactoryRemainsAnExplicitConstructionPolicy(): void
    {
        $container = new Container();
        $container->setFactory(ExplicitService::class, new ObjectFactory());

        $shared = $container->get(ExplicitService::class);
        $built = $container->build(ExplicitService::class, ['mode' => 'preview']);

        self::assertInstanceOf(ExplicitService::class, $shared);
        if (!$built instanceof ExplicitService) {
            self::fail('Expected ObjectFactory to construct an ExplicitService instance.');
        }
        self::assertSame($shared, $container->get(ExplicitService::class));
        self::assertNotSame($shared, $built);
        self::assertSame(['mode' => 'preview'], $built->options);
    }

    public function testAliasToFactoryClassPreservesExplicitFactoryRecipe(): void
    {
        $container = new Container();
        $container->setFactoryClass(ExplicitService::class, RecordingServiceFactory::class);
        $container->setAlias('explicit-service', ExplicitService::class);

        $service = $container->get('explicit-service');

        self::assertInstanceOf(ExplicitService::class, $service);
        self::assertSame(
            [[$container, ExplicitService::class, null]],
            RecordingServiceFactory::$invocations,
        );
    }

    public function testExplicitDefinitionsRetainLastDefinitionWinsSemantics(): void
    {
        $container = new Container();
        $factoryService = new ExplicitService();
        $storedService = new ExplicitService();

        $container->setFactory(
            ExplicitService::class,
            static fn (): ExplicitService => $factoryService,
        );
        self::assertSame($factoryService, $container->get(ExplicitService::class));

        $container->setFactoryClass(ExplicitService::class, RecordingServiceFactory::class);
        $factoryClassService = $container->get(ExplicitService::class);
        self::assertNotSame($factoryService, $factoryClassService);

        $container->set(ExplicitService::class, $storedService);
        self::assertSame($storedService, $container->get(ExplicitService::class));
    }
}
