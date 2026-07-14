<?php

declare(strict_types=1);

namespace ArpTest\Container;

use Arp\Container\Container;
use Arp\Container\ContainerInterface;
use Arp\Container\Exception\CircularDependencyException;
use Arp\Container\Exception\ContainerException;
use Arp\Container\Exception\InvalidArgumentException;
use Arp\Container\Exception\NotFoundException;
use Arp\Container\Provider\Exception\ServiceProviderException;
use Arp\Container\Provider\ServiceProviderInterface;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Psr\Container\ContainerExceptionInterface;

/**
 * @covers \Arp\Container\Container
 */
final class ContainerTest extends MockeryTestCase
{
    public function testImplementsContainerInterface(): void
    {
        $this->assertInstanceOf(ContainerInterface::class, new Container());
    }

    public function testHasWillReturnTrueForExistingService(): void
    {
        $container = new Container();

        $id = 'service';
        $service = new \stdClass();

        $this->assertFalse($container->has($id));

        $container->set($id, $service);

        $this->assertTrue($container->has($id));
    }

    public function testHasWillReturnFalseForNonExistingService(): void
    {
        $container = new Container();

        $id = 'missing-service';

        $this->assertFalse($container->has($id));
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testGetWillReturnAServiceByName(): void
    {
        $container = new Container();

        $id = \stdClass::class;
        $service = new \stdClass();

        $container->set($id, $service);

        $this->assertSame($service, $container->get($id));
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testGetWillReturnAServiceByAliasName(): void
    {
        $container = new Container();

        $alias = 'foo';
        $id = \stdClass::class;
        $service = new \stdClass();

        $container->set($id, $service);
        $container->setAlias($alias, $id);

        $this->assertSame($service, $container->get($alias));
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testTheDateOfTodayExampleInReadMe(): void
    {
        $container = new Container();

        $name = 'Today';
        $service = new \DateTime('today');
        $container->set($name, $service);

        $this->assertSame($service, $container->get($name));
    }

    /**
     * @throws InvalidArgumentException
     */
    public function testSetAliasWillThrowContainerExceptionIfTheServiceNameAliasedHasNotBeenRegistered(): void
    {
        $container = new Container();

        $alias = 'FooService';
        $name = 'TestService';

        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage(
            sprintf('Unable to configure alias \'%s\' for unknown service \'%s\'', $alias, $name)
        );

        $container->setAlias($alias, $name);
    }

    /**
     * @throws InvalidArgumentException
     */
    public function testSetAliasWillThrowContainerExceptionIfTheServiceNameIsIdenticalToTheAlias(): void
    {
        $container = new Container();

        $alias = 'TestService';
        $name = 'TestService';

        $container->set($name, new \stdClass());

        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage(
            sprintf('Unable to configure alias \'%s\' with identical service name \'%s\'', $alias, $name)
        );

        $container->setAlias($alias, $name);
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testGetWillThrowNotFoundExceptionIfRequestedServiceIsNotRegistered(): void
    {
        $container = new Container();

        $name = 'FooService';

        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage(
            sprintf('Service \'%s\' could not be found registered with the container', $name)
        );

        $container->get($name);
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testGetWillThrowContainerExceptionIfTheRegisteredFactoryIsNotCallable(): void
    {
        $container = new Container();

        $name = 'FooService';
        $factoryClassName = \stdClass::class;

        $container->setFactoryClass($name, $factoryClassName);

        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage(sprintf('Factory registered for service \'%s\', must be callable', $name));

        $container->get($name);
    }

    /**
     * Assert that we can pass a factory class name string to setFactory() and the service will be registered
     *
     * @throws ContainerException
     * @throws InvalidArgumentException
     */
    public function testStringFactoryPassedToSetFactoryIsRegistered(): void
    {
        $container = new Container();

        $this->assertFalse($container->has('Test'));
        $container->setFactory('Test', 'ThisIsAFactoryString');
        $this->assertTrue($container->has('Test'));
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testSetFactoryWithNonStringOrCallableWillThrowInvalidArgumentException(): void
    {
        $container = new Container();

        $name = \stdClass::class;
        $factory = new \stdClass();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            sprintf(
                'The \'factory\' argument must be of type \'string\' or \'callable\';'
                . '\'%s\' provided for service \'%s\'',
                get_debug_type($factory),
                $name
            )
        );

        $container->setFactory($name, $factory);
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testCircularConfigurationDependencyWithFactoryClassNameWillThrowContainerException(): void
    {
        $name = CallableMock::class;
        $factoryClassName = CallableMock::class;

        $container = new Container();
        $container->setFactoryClass($name, $factoryClassName);

        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage(
            sprintf('A circular configuration dependency was detected for service \'%s\'', $name)
        );

        $container->get($name);
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testFactoryCreationErrorWillBeCaughtAndRethrownAsContainerException(): void
    {
        $container = new Container();

        $name = 'FooService';
        $exceptionMessage = 'This is another test exception message';

        $factory = static function () use ($exceptionMessage): void {
            throw new \RuntimeException($exceptionMessage);
        };

        $container->setFactory($name, $factory);

        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage(
            sprintf('The service \'%s\' could not be created', $name)
        );

        $container->get($name);
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testGetWillCreateAndReturnUnregisteredServiceIfTheNameResolvesToAValidClassName(): void
    {
        $container = new Container();

        $name = \stdClass::class;
        $this->assertTrue($container->has($name));
        $service = $container->get(\stdClass::class);

        $this->assertInstanceOf($name, $service);
        $this->assertTrue($container->has($name));
        $this->assertSame($service, $container->get($name));
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testGetWillThrowContainerExceptionIfAFactoryDependencyCausesACircularCreationDependency(): void
    {
        $container = new Container();

        $factoryA = static function (ContainerInterface $container) {
            $serviceA = new \stdClass();
            $serviceA->serviceB = $container->get('ServiceB');
            return $serviceA;
        };

        $factoryB = static function (ContainerInterface $container) {
            $serviceB = new \stdClass();
            $serviceB->serviceA = $container->get('ServiceA');
            return $serviceB;
        };

        $container->setFactory('ServiceA', $factoryA);
        $container->setFactory('ServiceB', $factoryB);

        $this->expectException(CircularDependencyException::class);
        $this->expectExceptionMessage(
            sprintf(
                'A circular dependency has been detected for service \'%s\'. The dependency graph includes %s',
                'ServiceA',
                implode(',', ['ServiceA', 'ServiceB'])
            )
        );

        $container->get('ServiceA');
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testGetWillThrowContainerExceptionForInvalidRegisteredFactoryClassName(): void
    {
        $container = new Container();

        $serviceName = 'FooService';
        $factoryClassName = 'Foo\\Bar\\ClassNameThatDoesNotExist';

        // We should be able to add the invalid class without issues
        $container->setFactoryClass($serviceName, $factoryClassName);

        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage(
            sprintf(
                'Failed to create the factory for service \'%s\': The factory class \'%s\' could not be found',
                $serviceName,
                $factoryClassName
            )
        );

        // It is only when we requested the service via get that the factory creation should fail
        $container->get($serviceName);
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testBuildWillThrowNotFoundExceptionIfTheFactoryCannotBeResolvedFromName(): void
    {
        $container = new Container();

        $id = 'FooService';

        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage(
            sprintf('Unable to build service \'%s\': No valid factory could be found', $id)
        );

        $container->build($id);
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testBuildWillIgnorePreviouslySetServiceWhenCreatingViaFactory(): void
    {
        $container = new Container();

        $id = 'ServiceName';

        // Define our service
        $container->setFactory(
            $id,
            static function () {
                return new \stdClass();
            }
        );

        $service = $container->get($id);

        $builtService = $container->build($id);

        $this->assertInstanceOf(\stdClass::class, $service);
        $this->assertInstanceOf(\stdClass::class, $builtService);

        // The services should not be the same object instance
        $this->assertNotSame($service, $builtService);

        // We expect the existing service to not have been modified and additional calls to get
        // resolve to the existing set service (and will not execute the factory)
        $this->assertSame($service, $container->get($id));
    }


    /**
     * @throws ContainerExceptionInterface
     */
    public function testBuildWillResolveAliasToServiceName(): void
    {
        $container = new Container();

        $alias = 'FooAliasName';
        $id = 'FooServiceName';

        // Define our service
        $container->setFactory(
            $id,
            static function () {
                return new \stdClass();
            }
        );
        $container->setAlias($alias, $id);

        $this->assertInstanceOf(\stdClass::class, $container->build($alias));
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testConfigureWillThrowAContainerExceptionIfTheConfigurationFails(): void
    {
        $container = new Container();

        $provider = \Mockery::mock(ServiceProviderInterface::class);

        $exceptionMessage = 'This is a test exception message';
        $exceptionCode = 12345;
        $exception = new ServiceProviderException($exceptionMessage, $exceptionCode);

        $provider->expects('registerServices')
            ->with($container)
            ->andThrow($exception);

        try {
            $container->configure($provider);
            self::fail('Expected service provider configuration to fail.');
        } catch (ContainerException $caught) {
            self::assertSame($exceptionCode, $caught->getCode());
            self::assertSame($exception, $caught->getPrevious());
            self::assertSame(
                sprintf("Failed to register services using provider '%s'", get_class($provider)),
                $caught->getMessage(),
            );
        }
    }

    public function testConfigureWrapsUnexpectedProviderFailure(): void
    {
        $container = new Container();
        $provider = \Mockery::mock(ServiceProviderInterface::class);
        $exception = new \RuntimeException('Sensitive provider failure', 543);

        $provider->expects('registerServices')
            ->with($container)
            ->andThrow($exception);

        try {
            $container->configure($provider);
            self::fail('Expected service provider configuration to fail.');
        } catch (ContainerException $caught) {
            self::assertSame(543, $caught->getCode());
            self::assertSame($exception, $caught->getPrevious());
            self::assertSame(
                sprintf("Failed to register services using provider '%s'", get_class($provider)),
                $caught->getMessage(),
            );
        }
    }

    /**
     * @dataProvider getConfigureData
     *
     * @throws ContainerExceptionInterface
     */
    public function testConfigure(bool $viaConstructor): void
    {
        $fooService = new \stdClass();
        $barServiceFactory = static function () {
            return new \stdClass();
        };

        $serviceProvider = new class ($fooService, $barServiceFactory) implements ServiceProviderInterface {
            private \stdClass $fooService;
            private \Closure $barServiceFactory;

            public function __construct(\stdClass $fooService, \Closure $barServiceFactory)
            {
                $this->fooService = $fooService;
                $this->barServiceFactory = $barServiceFactory;
            }

            public function registerServices(ContainerInterface $container): void
            {
                $container->set('FooService', $this->fooService);
                $container->setFactory('BarService', $this->barServiceFactory);
            }
        };

        if ($viaConstructor) {
            $container = new Container($serviceProvider);
        } else {
            $container = new Container();
            $container->configure($serviceProvider);
        }
        $this->assertSame($fooService, $container->get('FooService'));
        $this->assertInstanceOf(\stdClass::class, $container->get('BarService'));
    }

    /**
     * @return array<string, array{bool}>
     */
    public static function getConfigureData(): array
    {
        return [
            'via constructor' => [true],
            'via configure' => [false],
        ];
    }
}
