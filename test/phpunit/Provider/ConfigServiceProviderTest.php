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
     * @throws ServiceProviderException
     */
    public function testRegisterServicesWithFactoriesAndServices(array $config): void
    {
        $serviceProvider = new ConfigServiceProvider($config);

        foreach ($config['services'] ?? [] as $id => $factory) {
            $this->container->expects('set')->with($id, $factory);
        }

        foreach ($config['factories'] ?? [] as $id => $factory) {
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
}
