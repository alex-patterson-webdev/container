<?php

declare(strict_types=1);

namespace ArpTest\Container;

use Arp\Container\Container;
use Arp\Container\ContainerInterface;
use Arp\Container\Exception\CircularDependencyException;
use Arp\Container\Exception\ContainerException;
use Arp\Container\Factory\ServiceFactoryInterface;
use Arp\Container\Provider\ServiceProviderInterface;
use ArpTest\Container\Fixture\StringCodeException;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * @covers \Arp\Container\Container
 */
final class ContainerBehaviorTest extends MockeryTestCase
{
    /**
     * @dataProvider storedValueProvider
     */
    public function testStoresAndReturnsFalsyAndScalarValues(mixed $value): void
    {
        $container = new Container();

        $container->set('value', $value);

        self::assertTrue($container->has('value'));
        self::assertSame($value, $container->get('value'));
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function storedValueProvider(): iterable
    {
        yield 'false' => [false];
        yield 'zero' => [0];
        yield 'empty string' => [''];
        yield 'integer' => [42];
        yield 'float' => [1.5];
        yield 'string' => ['value'];
        yield 'array' => [['key' => 'value']];
    }

    public function testSetReplacesAnExistingStoredValue(): void
    {
        $container = new Container();
        $original = new \stdClass();
        $replacement = new \stdClass();

        $container->set('service', $original);
        $container->set('service', $replacement);

        self::assertSame($replacement, $container->get('service'));
    }

    public function testHasReturnsFalseForUnregisteredClass(): void
    {
        $container = new Container();

        self::assertFalse($container->has(\stdClass::class));
    }

    public function testStoresAndReturnsNull(): void
    {
        $container = new Container();

        $container->set('value', null);

        self::assertTrue($container->has('value'));
        self::assertNull($container->get('value'));
    }

    public function testFactoryIsLazyAndItsResultIsShared(): void
    {
        $container = new Container();
        $service = new \stdClass();
        $factory = \Mockery::mock(ServiceFactoryInterface::class);

        $factory->expects('__invoke')
            ->once()
            ->with($container, 'service', null)
            ->andReturn($service);

        $container->setFactory('service', $factory);

        self::assertTrue($container->has('service'));

        $first = $container->get('service');
        $second = $container->get('service');

        self::assertSame($service, $first);
        self::assertSame($service, $second);
    }

    public function testBuildPassesOptionsAndDoesNotShareFactoryResults(): void
    {
        $container = new Container();
        $options = ['key' => 'value'];
        $first = new \stdClass();
        $second = new \stdClass();
        $factory = \Mockery::mock(ServiceFactoryInterface::class);

        $factory->expects('__invoke')
            ->twice()
            ->with($container, 'service', $options)
            ->andReturn($first, $second);

        $container->setFactory('service', $factory);

        self::assertSame($first, $container->build('service', $options));
        self::assertSame($second, $container->build('service', $options));
        self::assertTrue($container->has('service'));
    }

    /**
     * @dataProvider factoryValueProvider
     */
    public function testFactoryMayReturnAnyNonNullValue(mixed $value): void
    {
        $container = new Container();
        $container->setFactory('value', static fn (): mixed => $value);

        $first = $container->get('value');
        $second = $container->get('value');

        self::assertSame($value, $first);
        self::assertSame($value, $second);
    }

    public function testFactoryMayReturnNull(): void
    {
        $container = new Container();
        $container->setFactory('value', static fn (): null => null);

        self::assertNull($container->get('value'));
        self::assertTrue($container->has('value'));
        self::assertNull($container->get('value'));
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function factoryValueProvider(): iterable
    {
        yield 'false' => [false];
        yield 'zero' => [0];
        yield 'empty string' => [''];
        yield 'array' => [['key' => 'value']];
    }

    public function testContainerExceptionFromFactoryPropagatesUnchanged(): void
    {
        $container = new Container();
        $exception = new ContainerException('Factory failed');
        $container->setFactory(
            'service',
            static function () use ($exception): never {
                throw $exception;
            },
        );

        try {
            $container->get('service');
            self::fail('Expected the factory exception to be thrown.');
        } catch (ContainerExceptionInterface $caught) {
            self::assertSame($exception, $caught);
        }
    }

    public function testNonContainerFactoryExceptionIsWrappedWithPreviousException(): void
    {
        $container = new Container();
        $previous = new \RuntimeException('Sensitive failure detail', 123);
        $container->setFactory(
            'service',
            static function () use ($previous): never {
                throw $previous;
            },
        );

        try {
            $container->get('service');
            self::fail('Expected a container exception to be thrown.');
        } catch (ContainerException $caught) {
            self::assertSame(123, $caught->getCode());
            self::assertSame($previous, $caught->getPrevious());
            self::assertSame(
                "The service 'service' could not be created",
                $caught->getMessage(),
            );
        }
    }

    /**
     * @dataProvider resolutionMethodProvider
     */
    public function testFactoryExceptionWithStringCodeIsWrappedWithPreviousException(string $method): void
    {
        $container = new Container();
        $previous = new StringCodeException();
        $container->setFactory(
            'service',
            static function () use ($previous): never {
                throw $previous;
            },
        );

        try {
            'build' === $method ? $container->build('service') : $container->get('service');
            self::fail('Expected a container exception to be thrown.');
        } catch (ContainerException $caught) {
            self::assertSame(0, $caught->getCode());
            self::assertSame($previous, $caught->getPrevious());
            self::assertSame(
                "The service 'service' could not be created",
                $caught->getMessage(),
            );
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function resolutionMethodProvider(): iterable
    {
        yield 'get' => ['get'];
        yield 'build' => ['build'];
    }

    public function testProviderExceptionWithStringCodeIsWrappedWithPreviousException(): void
    {
        $container = new Container();
        $previous = new StringCodeException();
        $provider = \Mockery::mock(ServiceProviderInterface::class);

        $provider->expects('registerServices')
            ->once()
            ->with($container)
            ->andThrow($previous);

        try {
            $container->configure($provider);
            self::fail('Expected a container exception to be thrown.');
        } catch (ContainerException $caught) {
            self::assertSame(0, $caught->getCode());
            self::assertSame($previous, $caught->getPrevious());
        }
    }

    public function testMissingFactoryDependencyIsAConstructionFailureForRequestedService(): void
    {
        $container = new Container();
        $container->setFactory(
            'service',
            static fn (ContainerInterface $container): mixed => $container->get('missing-dependency'),
        );

        try {
            $container->get('service');
            self::fail('Expected a container exception to be thrown.');
        } catch (ContainerExceptionInterface $caught) {
            self::assertNotInstanceOf(NotFoundExceptionInterface::class, $caught);
            self::assertInstanceOf(NotFoundExceptionInterface::class, $caught->getPrevious());
        }
    }

    public function testResolutionStateIsClearedAfterFactoryFailure(): void
    {
        $container = new Container();
        $service = new \stdClass();
        $attempt = 0;
        $container->setFactory(
            'service',
            static function () use (&$attempt, $service): object {
                if (0 === $attempt++) {
                    throw new \RuntimeException('First attempt failed');
                }

                return $service;
            },
        );

        try {
            $container->get('service');
            self::fail('Expected the first factory attempt to fail.');
        } catch (ContainerException) {
        }

        self::assertSame($service, $container->get('service'));
    }

    public function testResolutionCanBeRetriedAfterMissingDependencyIsRegistered(): void
    {
        $container = new Container();
        $dependency = new \stdClass();
        $container->setFactory(
            'service',
            static fn (ContainerInterface $container): mixed => $container->get('dependency'),
        );

        try {
            $container->get('service');
            self::fail('Expected the missing dependency to fail the first attempt.');
        } catch (ContainerException) {
        }

        $container->set('dependency', $dependency);

        self::assertSame($dependency, $container->get('service'));
    }

    public function testBuildDetectsCircularFactoryDependency(): void
    {
        $container = new Container();
        $container->setFactory(
            'service',
            static fn (ContainerInterface $container): mixed => $container->build('service'),
        );

        $this->expectException(CircularDependencyException::class);
        $this->expectExceptionMessage(
            "A circular dependency has been detected for service 'service'. "
            . 'The dependency graph includes service',
        );

        $container->build('service');
    }

    public function testIndirectFactoryClassCycleIsDetected(): void
    {
        $container = new Container();
        $container->setFactoryClass('service-a', 'service-b');
        $container->setFactoryClass('service-b', 'service-a');

        $this->expectException(CircularDependencyException::class);
        $this->expectExceptionMessage(
            "A circular dependency has been detected for service 'service-a'. "
            . 'The dependency graph includes service-a,service-b',
        );

        $container->get('service-a');
    }

    public function testResolutionStateIsClearedAfterCircularDependency(): void
    {
        $container = new Container();
        $container->setFactory(
            'service-a',
            static fn (ContainerInterface $container): mixed => $container->get('service-b'),
        );
        $container->setFactory(
            'service-b',
            static fn (ContainerInterface $container): mixed => $container->get('service-a'),
        );

        try {
            $container->get('service-a');
            self::fail('Expected circular service factories to fail.');
        } catch (CircularDependencyException) {
        }

        $service = new \stdClass();
        $container->setFactory('service-a', static fn (): object => $service);

        self::assertSame($service, $container->get('service-a'));
    }

    public function testAliasPassesTargetServiceNameToFactory(): void
    {
        $container = new Container();
        $service = new \stdClass();
        $factory = \Mockery::mock(ServiceFactoryInterface::class);

        $factory->expects('__invoke')
            ->once()
            ->with($container, 'service', null)
            ->andReturn($service);

        $container->setFactory('service', $factory);
        $container->setAlias('alias', 'service');

        self::assertSame($service, $container->get('alias'));
    }

    public function testFactoryClassMayReferenceARegisteredFactoryServiceAndMethod(): void
    {
        $container = new Container();
        $service = new \stdClass();
        $factory = new class ($service) {
            public function __construct(private readonly object $service)
            {
            }

            /**
             * @param array<array-key, mixed>|null $options
             */
            public function create(
                ContainerInterface $container,
                string $name,
                ?array $options = null,
            ): object {
                return $this->service;
            }
        };

        $container->set('factory-service', $factory);
        $container->setFactoryClass('service', 'factory-service', 'create');

        self::assertSame($service, $container->get('service'));
    }
}
