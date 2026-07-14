<?php

declare(strict_types=1);

namespace ArpTest\Container\Provider;

use Arp\Container\ContainerInterface;
use Arp\Container\Exception\ContainerException;
use Arp\Container\Provider\ConfigServiceProvider;
use Arp\Container\Provider\Exception\ServiceProviderException;
use Arp\Container\Provider\ServiceProviderInterface;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Mockery\MockInterface;

/**
 * @covers \Arp\Container\Provider\ConfigServiceProvider
 */
final class ConfigServiceProviderTest extends MockeryTestCase
{
    private ContainerInterface&MockInterface $container;

    public function setUp(): void
    {
        $this->container = \Mockery::mock(ContainerInterface::class);
    }

    public function testImplementsServiceProviderInterface(): void
    {
        $this->assertInstanceOf(ServiceProviderInterface::class, new ConfigServiceProvider([]));
    }

    /**
     * @throws ServiceProviderException
     */
    public function testRegisterServicesWillThrowServiceProviderExceptionIfTheServiceAliasCannotBeSet(): void
    {
        $service = new \stdClass();
        $serviceName = 'FooService';
        $aliasName = 'FooAlias';

        $config = [
            'services' => [
                $serviceName => $service,
            ],
            'aliases'  => [
                $aliasName => $serviceName,
            ],
        ];

        $exceptionMessage = 'Test exception message';
        $exceptionCode = 12345;
        $exception = new ContainerException($exceptionMessage, $exceptionCode);

        $this->container->expects('set')
            ->with($serviceName, $service);

        $this->container->expects('setAlias')
            ->with($aliasName, $serviceName)
            ->andThrow($exception);

        $this->expectException(ServiceProviderException::class);
        $this->expectExceptionCode($exceptionCode);
        $this->expectExceptionMessage(
            sprintf(
                'Failed to register alias \'%s\' for service \'%s\': %s',
                $aliasName,
                $serviceName,
                $exceptionMessage,
            ),
        );

        (new ConfigServiceProvider($config))->registerServices($this->container);
    }

    /**
     * @throws ServiceProviderException
     */
    public function testRegisterServicesWillThrowServiceProviderExceptionIfTheArrayServiceIsInvalid(): void
    {
        $serviceName = 'FooService';

        $config = [
            'factories' => [
                $serviceName => [],
            ],
        ];

        $this->expectException(ServiceProviderException::class);
        $this->expectExceptionMessage(
            sprintf('Failed to register service \'%s\': The provided array configuration is invalid', $serviceName)
        );

        (new ConfigServiceProvider($config))->registerServices($this->container);
    }

    /**
     * @dataProvider getRegisterServicesWithFactoriesAndServicesData
     *
     * @param array<string, mixed> $config
     *
     * @throws ServiceProviderException
     */
    public function testRegisterServicesWithFactoriesAndServices(array $config): void
    {
        $serviceProvider = new ConfigServiceProvider($config);

        $services = $config['services'] ?? [];
        $factories = $config['factories'] ?? [];

        if (!is_array($services) || !is_array($factories)) {
            self::fail('The test provider must supply array configuration sections.');
        }

        foreach ($services as $id => $factory) {
            $this->container->expects('set')->with($id, $factory);
        }

        foreach ($factories as $id => $factory) {
            if (is_callable($factory)) {
                $this->container->expects('setFactory')->with($id, $factory);
                continue;
            }

            if (is_string($factory)) {
                $this->container->expects('setFactoryClass')->with($id, $factory);
                continue;
            }

            if (is_array($factory)) {
                if (is_callable($factory)) {
                    $this->container->expects('setFactory')->with($id, $factory);
                    continue;
                }

                if (isset($factory[0]) && is_string($factory[0])) {
                    $this->container->expects('setFactoryClass')->with($id, $factory[0], $factory[1] ?? '__invoke');
                }
            }
        }

        $serviceProvider->registerServices($this->container);
    }

    /**
     * @return array<int, array{array<string, mixed>}>
     */
    public static function getRegisterServicesWithFactoriesAndServicesData(): array
    {
        return [
            [
                [
                    ConfigServiceProvider::FACTORIES => [
                        'FooService' => static function () {
                            return 'Hi';
                        },
                    ],
                ],
            ],

            [
                [
                    'services' => [
                        'FooService' => new \stdClass(),
                        'BarService' => new \stdClass(),
                        'Baz'        => 123,
                    ],
                ],
            ],

            // Array based registration for non-callable factory object with custom method name 'create'
            [
                [
                    'factories' => [
                        'FooService' => [
                            new class () {
                                public function create(): \stdClass
                                {
                                    return new \stdClass();
                                }
                            },
                            'create',
                        ],
                    ],
                ],
            ],

            // String and array based registration
            [
                [
                    'factories' => [
                        'FooService' => 'StringFactoryName',
                        'BazService' => [\stdClass::class],
                        'BarService' => ['StringBarServiceFactory', 'methodNameThatWillBeCalled'],
                        'ZapService' => ['ZapServiceFactory', '__invoke'],
                    ],
                ],
            ],
        ];
    }

    /**
     * @throws ServiceProviderException
     */
    public function testArrayFactoryWithNonCallableMethodWillThrowServiceProviderException(): void
    {
        $serviceName = 'FooService';
        $config = [
            'factories' => [
                $serviceName => [new \stdClass(), 'create'], // not-callable
            ],
        ];

        $this->expectException(ServiceProviderException::class);
        $this->expectExceptionMessage(
            sprintf('Failed to register service \'%s\': The factory provided is not callable', $serviceName),
        );

        (new ConfigServiceProvider($config))->registerServices($this->container);
    }

    /**
     * @throws ServiceProviderException
     */
    public function testRegistrationOfStringFactories(): void
    {
        $serviceName = 'Test123';
        $factoryName = \stdClass::class;
        $config = [
            'factories' => [
                $serviceName => $factoryName,
            ],
        ];

        $this->container->expects('setFactoryClass')->with($serviceName, $factoryName);

        // We provide an adapter mock that doesn't implement FactoryClassAwareInterface
        (new ConfigServiceProvider($config))->registerServices($this->container);
    }

    /**
     * @dataProvider invalidSectionProvider
     */
    public function testInvalidSectionTypeThrowsServiceProviderException(string $section, mixed $value): void
    {
        $this->expectException(ServiceProviderException::class);
        $this->expectExceptionMessage(sprintf("The '%s' configuration must be an array", $section));

        (new ConfigServiceProvider([$section => $value]))->registerServices($this->container);
    }

    /**
     * @return iterable<string, array{string, mixed}>
     */
    public static function invalidSectionProvider(): iterable
    {
        yield 'services string' => [ConfigServiceProvider::SERVICES, 'invalid'];
        yield 'factories integer' => [ConfigServiceProvider::FACTORIES, 123];
        yield 'aliases object' => [ConfigServiceProvider::ALIASES, new \stdClass()];
    }

    /**
     * @dataProvider invalidIdentifierProvider
     *
     * @param array<string, mixed> $config
     */
    public function testInvalidIdentifierThrowsServiceProviderException(array $config, string $message): void
    {
        $this->expectException(ServiceProviderException::class);
        $this->expectExceptionMessage($message);

        (new ConfigServiceProvider($config))->registerServices($this->container);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalidIdentifierProvider(): iterable
    {
        yield 'numeric service identifier' => [
            [ConfigServiceProvider::SERVICES => [0 => 'value']],
            "Invalid service identifier in 'services': expected string, int provided",
        ];
        yield 'numeric factory identifier' => [
            [ConfigServiceProvider::FACTORIES => [0 => static fn (): null => null]],
            "Invalid service identifier in 'factories': expected string, int provided",
        ];
        yield 'numeric alias identifier' => [
            [ConfigServiceProvider::ALIASES => [0 => 'service']],
            "Invalid alias identifier in 'aliases': expected string, int provided",
        ];
        yield 'non-string alias target' => [
            [ConfigServiceProvider::ALIASES => ['alias' => 123]],
            "Invalid service identifier in 'aliases': expected string, int provided",
        ];
    }

    /**
     * @dataProvider invalidFactoryProvider
     */
    public function testInvalidFactoryDefinitionThrowsServiceProviderException(mixed $factory): void
    {
        $this->expectException(ServiceProviderException::class);
        $this->expectExceptionMessage("Failed to register service 'service': The factory provided is not callable");

        (new ConfigServiceProvider([
            ConfigServiceProvider::FACTORIES => ['service' => $factory],
        ]))->registerServices($this->container);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidFactoryProvider(): iterable
    {
        yield 'integer' => [123];
        yield 'object' => [new \stdClass()];
        yield 'invalid array first element' => [[123, '__invoke']];
    }

    public function testInvalidFactoryMethodThrowsServiceProviderException(): void
    {
        $this->expectException(ServiceProviderException::class);
        $this->expectExceptionMessage(
            "Failed to register service 'service': The factory method must be a string",
        );

        (new ConfigServiceProvider([
            ConfigServiceProvider::FACTORIES => ['service' => [\stdClass::class, 123]],
        ]))->registerServices($this->container);
    }

    public function testServiceRegistrationContainerFailureIsWrapped(): void
    {
        $previous = new ContainerException('Container rejected service', 789);
        $this->container->expects('set')
            ->with('service', 'value')
            ->andThrow($previous);

        try {
            (new ConfigServiceProvider([
                ConfigServiceProvider::SERVICES => ['service' => 'value'],
            ]))->registerServices($this->container);
            self::fail('Expected service registration to fail.');
        } catch (ServiceProviderException $caught) {
            self::assertSame(789, $caught->getCode());
            self::assertSame($previous, $caught->getPrevious());
            self::assertSame(
                "Failed to register service 'service': Container rejected service",
                $caught->getMessage(),
            );
        }
    }
}
