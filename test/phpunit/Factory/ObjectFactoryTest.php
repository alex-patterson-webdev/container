<?php

declare(strict_types=1);

namespace ArpTest\Container\Factory;

use Arp\Container\ContainerInterface;
use Arp\Container\Factory\Exception\ServiceFactoryException;
use Arp\Container\Factory\ObjectFactory;
use Arp\Container\Factory\ServiceFactoryInterface;
use ArpTest\Container\Fixture\AbstractService;
use ArpTest\Container\Fixture\OptionsAwareService;
use ArpTest\Container\Fixture\StringCodeException;
use ArpTest\Container\Fixture\StringCodeThrowingService;
use ArpTest\Container\Fixture\ThrowingService;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Arp\Container\Factory\ObjectFactory
 *
 * @author  Alex Patterson <alex.patterson.webdev@gmail.com>
 * @package ArpTest\Container\Factory
 */
final class ObjectFactoryTest extends TestCase
{
    /**
     * Assert that the object factory implements ServiceFactoryInterface
     */
    public function testImplementsServiceFactoryInterface(): void
    {
        $factory = new ObjectFactory();

        $this->assertInstanceOf(ServiceFactoryInterface::class, $factory);
    }

    /**
     * Assert that if the requested $name of the service does not map to a valid class name, a ServiceFactoryException
     * is thrown from __invoke()
     *
     * @throws ServiceFactoryException
     */
    public function testNameIsInvalidClassNameWillThrowServiceFactoryException(): void
    {
        $factory = new ObjectFactory();

        $name = 'Foo'; // non-existing class name

        $container = $this->createMock(ContainerInterface::class);

        $this->expectException(ServiceFactoryException::class);
        $this->expectExceptionMessage(
            sprintf(
                'Unable to create a new object from requested service \'%s\': '
                . 'The service name does not resolve to a valid class name',
                $name
            )
        );

        $factory($container, $name);
    }

    /**
     * Assert that a new object will be created from the provided service name
     *
     * @dataProvider getInvokeWillCreateObjectFromServiceNameIfValidClassNameData
     *
     * @param class-string<object> $className
     *
     * @throws ServiceFactoryException
     */
    public function testInvokeWillCreateObjectFromServiceNameIfValidClassName(string $className): void
    {
        $factory = new ObjectFactory();

        $container = $this->createMock(ContainerInterface::class);

        $this->assertInstanceOf($className, $factory($container, $className));
    }

    /**
     * @return array<int, array{class-string<object>}>
     */
    public static function getInvokeWillCreateObjectFromServiceNameIfValidClassNameData(): array
    {
        return [
            [
                \stdClass::class,
            ],
            [
                \DateTime::class,
            ],
        ];
    }

    public function testOptionsArePassedAsOneConstructorArgument(): void
    {
        $factory = new ObjectFactory();
        $container = $this->createMock(ContainerInterface::class);
        $options = ['key' => 'value'];

        $service = $factory($container, OptionsAwareService::class, $options);

        if (!$service instanceof OptionsAwareService) {
            self::fail('Expected the options-aware fixture service.');
        }

        $this->assertSame($options, $service->options);
    }

    public function testNonInstantiableClassThrowsServiceFactoryException(): void
    {
        $factory = new ObjectFactory();
        $container = $this->createMock(ContainerInterface::class);

        $this->expectException(ServiceFactoryException::class);
        $this->expectExceptionMessage(
            sprintf(
                "Unable to create a new object from requested service '%s': The class is not instantiable",
                AbstractService::class,
            ),
        );

        $factory($container, AbstractService::class);
    }

    public function testConstructorFailureIsWrappedAndPreserved(): void
    {
        $factory = new ObjectFactory();
        $container = $this->createMock(ContainerInterface::class);

        try {
            $factory($container, ThrowingService::class);
            self::fail('Expected object construction to fail.');
        } catch (ServiceFactoryException $caught) {
            self::assertSame(456, $caught->getCode());
            self::assertInstanceOf(\RuntimeException::class, $caught->getPrevious());
            self::assertSame(
                sprintf("Unable to create a new object from requested service '%s'", ThrowingService::class),
                $caught->getMessage(),
            );
        }
    }

    public function testConstructorFailureWithStringCodeIsWrappedAndPreserved(): void
    {
        $factory = new ObjectFactory();
        $container = $this->createMock(ContainerInterface::class);

        try {
            $factory($container, StringCodeThrowingService::class);
            self::fail('Expected object construction to fail.');
        } catch (ServiceFactoryException $caught) {
            self::assertSame(0, $caught->getCode());
            self::assertInstanceOf(StringCodeException::class, $caught->getPrevious());
        }
    }
}
