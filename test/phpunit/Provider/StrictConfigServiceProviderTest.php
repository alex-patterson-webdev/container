<?php

declare(strict_types=1);

namespace ArpTest\Container\Provider;

use Arp\Container\Container;
use Arp\Container\ContainerInterface;
use Arp\Container\Exception\ContainerException;
use Arp\Container\Provider\ConfigServiceProvider;
use Arp\Container\Provider\Exception\ServiceProviderException;
use Arp\Container\Provider\StrictConfigServiceProvider;
use Mockery\Adapter\Phpunit\MockeryTestCase;

/**
 * @covers \Arp\Container\Provider\StrictConfigServiceProvider
 */
final class StrictConfigServiceProviderTest extends MockeryTestCase
{
    private const SECRET = 'made-up-secret';

    public function testValidConfigurationIsRegisteredLikeTheExistingProvider(): void
    {
        $config = [
            'services' => ['name' => 'Example', 'nothing' => null],
            'factories' => [
                'class' => \ArrayObject::class,
                'closure' => static fn (ContainerInterface $container): mixed => $container->get('name'),
            ],
            'aliases' => ['first' => 'closure', 'second' => 'first'],
        ];
        $strict = new Container(new StrictConfigServiceProvider($config));
        $existing = new Container(new ConfigServiceProvider($config));

        self::assertEquals($existing, $strict);
        self::assertSame('Example', $strict->get('second'));
        self::assertTrue($strict->has('nothing'));
    }

    public function testEveryFindingIsInTheMessageAndNothingIsRegistered(): void
    {
        $container = \Mockery::mock(ContainerInterface::class);
        $container->shouldNotReceive('set', 'setFactory', 'setFactoryClass', 'setAlias', 'remove');
        $provider = new StrictConfigServiceProvider([
            'services' => ['valid' => 1],
            'factorys' => [],
            'factories' => ['valid' => 'Example\Factory', 'invalid' => 123],
        ]);

        self::assertSame(
            'The configuration is not valid. Section 2 is unknown; use "services", "factories" or "aliases". '
            . 'Entry 2 of "factories" must be a class name, a callable or [class, method]',
            self::refusal($provider, $container),
        );
    }

    public function testEveryInvalidAliasIsInTheMessageAndNothingIsRegistered(): void
    {
        $container = new Container();
        $provider = new StrictConfigServiceProvider([
            'services' => ['service' => 1],
            'aliases' => ['valid' => 'service', 'unknown' => 'missing', 'late' => 'later', 'later' => 'service'],
        ]);

        self::assertSame(
            'The configuration is not valid. Entry 2 of "aliases" points to an unknown service. '
            . 'Entry 3 of "aliases" points to an alias that is listed after it',
            self::refusal($provider, $container),
        );
        self::assertFalse($container->has('service'));
        self::assertFalse($container->has('valid'));
    }

    public function testAliasesAreCheckedOnlyWhenTheDefinitionsAreValid(): void
    {
        $provider = new StrictConfigServiceProvider([
            'factorys' => ['service' => 'Example\Factory'],
            'aliases' => ['alias' => 'service'],
        ]);

        self::assertSame(
            'The configuration is not valid. Section 1 is unknown; use "services", "factories" or "aliases"',
            self::refusal($provider, new Container()),
        );
    }

    public function testAliasCanPointToAServiceThatTheContainerAlreadyHas(): void
    {
        $container = new Container();
        $container->set('existing', 'value');

        $container->configure(new StrictConfigServiceProvider(['aliases' => ['alias' => 'existing']]));

        self::assertSame('value', $container->get('alias'));
    }

    public function testProviderCanBeAppliedToSeveralContainers(): void
    {
        $provider = new StrictConfigServiceProvider(['services' => ['service' => 1]]);

        $first = new Container($provider);
        $second = new Container($provider);

        self::assertSame(1, $first->get('service'));
        self::assertSame(1, $second->get('service'));
    }

    public function testFailureDuringRegistrationIsPassedOn(): void
    {
        $container = new Container();
        $container->set('service', 1);
        $container->setAlias('existing', 'service');

        $this->expectException(ServiceProviderException::class);
        $this->expectExceptionMessage("Unable to configure circular alias 'service'");

        (new StrictConfigServiceProvider(['aliases' => ['service' => 'existing']]))->registerServices($container);
    }

    /**
     * @dataProvider entryPointProvider
     *
     * @param \Closure(Container, array<string, mixed>): void $apply
     */
    public function testExceptionContainsNoPrivateText(\Closure $apply): void
    {
        $container = new Container();
        $container->set('existing', self::SECRET);
        $ignoreArguments = (string) ini_set('zend.exception_ignore_args', '0');

        try {
            $apply(
                $container,
                [
                    'services' => [self::SECRET => self::SECRET],
                    'aliases' => [self::SECRET . 'alias' => self::SECRET . 'unknown'],
                ],
            );
            self::fail('Expected the configuration to be refused.');
        } catch (ContainerException | ServiceProviderException $caught) {
            $output = '';
            for ($exception = $caught; null !== $exception; $exception = $exception->getPrevious()) {
                // Only the frames of this package, because the test's own frames contain the secret.
                $frames = array_filter(
                    $exception->getTrace(),
                    static fn (array $frame): bool => str_starts_with($frame['class'] ?? '', 'Arp\Container\\'),
                );
                self::assertNotSame([], array_filter(array_column($frames, 'args')));
                $output .= $exception->getMessage() . print_r($frames, true);
            }

            self::assertStringNotContainsString(self::SECRET, $output);
            self::assertStringContainsString('Entry 1 of "aliases" points to an unknown service', $output);
        } finally {
            ini_set('zend.exception_ignore_args', $ignoreArguments);
        }
    }

    /**
     * @return iterable<string, array{\Closure(Container, array<string, mixed>): void}>
     */
    public static function entryPointProvider(): iterable
    {
        yield 'constructor of the container' => [
            static function (Container $container, array $config): void {
                new Container(new StrictConfigServiceProvider($config));
            },
        ];
        yield 'configure()' => [
            static function (Container $container, array $config): void {
                $container->configure(new StrictConfigServiceProvider($config));
            },
        ];
        yield 'registerServices()' => [
            static function (Container $container, array $config): void {
                (new StrictConfigServiceProvider($config))->registerServices($container);
            },
        ];
    }

    private static function refusal(StrictConfigServiceProvider $provider, ContainerInterface $container): string
    {
        try {
            $provider->registerServices($container);
        } catch (ServiceProviderException $caught) {
            return $caught->getMessage();
        }

        self::fail('Expected the configuration to be refused.');
    }
}
