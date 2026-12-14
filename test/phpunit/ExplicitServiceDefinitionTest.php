<?php

declare(strict_types=1);

namespace ArpTest\Container;

use Arp\Container\Container;
use Arp\Container\Exception\InvalidArgumentException;
use Arp\Container\Exception\NotFoundException;
use Arp\Container\Factory\ObjectFactory;
use Arp\Container\Factory\ServiceFactoryInterface;
use Arp\Container\Provider\ConfigServiceProvider;
use Arp\Container\Registry\ContainerRegistry;
use Arp\Container\Registry\Registry;
use ArpTest\Container\Fixture\ConstructorCounterService;
use ArpTest\Container\Fixture\ExplicitService;
use ArpTest\Container\Fixture\RecordingServiceFactory;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Psr\Container\NotFoundExceptionInterface;

/**
 * @covers \Arp\Container\Container
 */
final class ExplicitServiceDefinitionTest extends MockeryTestCase
{
    protected function setUp(): void
    {
        ConstructorCounterService::reset();
        RecordingServiceFactory::reset();
    }

    public function testUnregisteredFqcnIsNeverInferredOrStored(): void
    {
        $services = new Registry();
        $factories = new Registry();
        $factoryClasses = new Registry();
        $requested = new Registry();
        $container = new Container(containerRegistry: new ContainerRegistry(
            services: $services,
            factories: $factories,
            factoryClasses: $factoryClasses,
            requested: $requested,
        ));

        self::assertTrue(class_exists(ConstructorCounterService::class));
        self::assertFalse($container->has(ConstructorCounterService::class));
        self::assertSame(0, ConstructorCounterService::$constructions);
        self::assertTrue($services->isEmpty());
        self::assertTrue($factories->isEmpty());
        self::assertTrue($factoryClasses->isEmpty());
        self::assertTrue($requested->isEmpty());

        try {
            $container->get(ConstructorCounterService::class);
            self::fail('Expected an unregistered class ID to be missing.');
        } catch (NotFoundExceptionInterface $caught) {
            self::assertSame(
                sprintf(
                    "Service '%s' could not be found registered with the container",
                    ConstructorCounterService::class,
                ),
                $caught->getMessage(),
            );
        }

        self::assertSame(0, ConstructorCounterService::$constructions);
        self::assertTrue($services->isEmpty());
        self::assertTrue($factories->isEmpty());
        self::assertTrue($factoryClasses->isEmpty());
        self::assertTrue($requested->isEmpty());

        try {
            $container->build(ConstructorCounterService::class);
            self::fail('Expected an unregistered class ID to have no build recipe.');
        } catch (NotFoundException $caught) {
            self::assertSame(
                sprintf(
                    "Unable to build service '%s': No valid factory could be found",
                    ConstructorCounterService::class,
                ),
                $caught->getMessage(),
            );
        }

        self::assertSame(0, ConstructorCounterService::$constructions);
        self::assertTrue($services->isEmpty());
        self::assertTrue($factories->isEmpty());
        self::assertTrue($factoryClasses->isEmpty());
        self::assertTrue($requested->isEmpty());

        $container->setFactory(ConstructorCounterService::class, new ObjectFactory());

        self::assertTrue($container->has(ConstructorCounterService::class));
        self::assertInstanceOf(
            ConstructorCounterService::class,
            $container->get(ConstructorCounterService::class),
        );
        self::assertSame(1, ConstructorCounterService::$constructions);
    }

    public function testAliasRejectsUnregisteredFqcnWithoutConstruction(): void
    {
        $container = new Container();

        try {
            $container->setAlias('counter-service', ConstructorCounterService::class);
            self::fail('Expected an alias to an unregistered class ID to be rejected.');
        } catch (InvalidArgumentException $caught) {
            self::assertSame(
                sprintf(
                    "Unable to configure alias 'counter-service' for unknown service '%s'",
                    ConstructorCounterService::class,
                ),
                $caught->getMessage(),
            );
        }

        self::assertSame(0, ConstructorCounterService::$constructions);
        self::assertFalse($container->has('counter-service'));

        $service = new ConstructorCounterService();
        $container->set(ConstructorCounterService::class, $service);
        $container->setAlias('counter-service', ConstructorCounterService::class);

        self::assertTrue($container->has('counter-service'));
        self::assertSame($service, $container->get('counter-service'));
    }

    public function testRemoveDoesNotRestoreImplicitAvailabilityForClassIdentifier(): void
    {
        $container = new Container();
        $container->setFactoryClass(
            ExplicitService::class,
            RecordingServiceFactory::class,
        );

        self::assertInstanceOf(ExplicitService::class, $container->get(ExplicitService::class));

        $container->remove(ExplicitService::class);

        self::assertFalse($container->has(ExplicitService::class));

        $this->expectException(NotFoundExceptionInterface::class);
        $container->get(ExplicitService::class);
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

        $first = $container->get(ExplicitService::class);
        $second = $container->get(ExplicitService::class);

        self::assertSame($shared, $first);
        self::assertSame($shared, $second);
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

    public function testObjectFactoryClassRemainsAnExplicitConstructionPolicy(): void
    {
        $container = new Container();
        $container->setFactoryClass(ConstructorCounterService::class, ObjectFactory::class);

        $shared = $container->get(ConstructorCounterService::class);
        $built = $container->build(ConstructorCounterService::class);

        self::assertInstanceOf(ConstructorCounterService::class, $shared);
        self::assertInstanceOf(ConstructorCounterService::class, $built);
        self::assertSame($shared, $container->get(ConstructorCounterService::class));
        self::assertNotSame($shared, $built);
        self::assertSame(2, ConstructorCounterService::$constructions);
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
