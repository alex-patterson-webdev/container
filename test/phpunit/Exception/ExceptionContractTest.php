<?php

declare(strict_types=1);

namespace ArpTest\Container\Exception;

use Arp\Container\Exception\CircularDependencyException;
use Arp\Container\Exception\ContainerException;
use Arp\Container\Exception\InvalidArgumentException;
use Arp\Container\Exception\NotFoundException;
use Arp\Container\Exception\RuntimeException;
use Arp\Container\Factory\Exception\ServiceFactoryException;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

final class ExceptionContractTest extends TestCase
{
    /**
     * @dataProvider containerExceptionProvider
     */
    public function testContainerFailuresImplementPsrContainerExceptionInterface(
        ContainerExceptionInterface $exception,
    ): void {
        self::assertInstanceOf(ContainerExceptionInterface::class, $exception);
    }

    /**
     * @return iterable<string, array{ContainerExceptionInterface}>
     */
    public static function containerExceptionProvider(): iterable
    {
        yield 'container' => [new ContainerException()];
        yield 'runtime' => [new RuntimeException()];
        yield 'circular dependency' => [new CircularDependencyException()];
        yield 'invalid argument' => [new InvalidArgumentException()];
        yield 'factory' => [new ServiceFactoryException()];
        yield 'not found' => [new NotFoundException()];
    }

    public function testNotFoundFailureImplementsPsrNotFoundInterface(): void
    {
        $exception = new NotFoundException();

        self::assertInstanceOf(NotFoundExceptionInterface::class, $exception);
        self::assertInstanceOf(ContainerExceptionInterface::class, $exception);
    }
}
