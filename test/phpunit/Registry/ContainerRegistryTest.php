<?php

declare(strict_types=1);

namespace ArpTest\Container\Registry;

use Arp\Container\Registry\ContainerRegistry;
use Arp\Container\Registry\ContainerRegistryInterface;
use Arp\Container\Registry\Registry;
use Mockery\Adapter\Phpunit\MockeryTestCase;

/**
 * @covers \Arp\Container\Registry\ContainerRegistry
 */
final class ContainerRegistryTest extends MockeryTestCase
{
    public function testImplementsContainerRegistryInterface(): void
    {
        $this->assertInstanceOf(ContainerRegistryInterface::class, new ContainerRegistry());
    }

    public function testAliasesReturnsRegistry(): void
    {
        $registry = new ContainerRegistry();

        $this->assertInstanceOf(Registry::class, $registry->aliases());
    }

    public function testAliasesReturnsCustomRegistry(): void
    {
        $customRegistry = new Registry();

        $registry = new ContainerRegistry(aliases: $customRegistry);

        $this->assertSame($customRegistry, $registry->aliases());
    }

    public function testServicesReturnsRegistry(): void
    {
        $registry = new ContainerRegistry();

        $this->assertInstanceOf(Registry::class, $registry->services());
    }

    public function testServicesReturnsCustomRegistry(): void
    {
        $customRegistry = new Registry();

        $registry = new ContainerRegistry(services: $customRegistry);

        $this->assertSame($customRegistry, $registry->services());
    }

    public function testFactoriesReturnsRegistry(): void
    {
        $registry = new ContainerRegistry();

        $this->assertInstanceOf(Registry::class, $registry->factories());
    }

    public function testFactoriesReturnsCustomRegistry(): void
    {
        $customRegistry = new Registry();

        $registry = new ContainerRegistry(factories: $customRegistry);

        $this->assertSame($customRegistry, $registry->factories());
    }

    public function testFactoryClassesReturnsRegistry(): void
    {
        $registry = new ContainerRegistry();

        $this->assertInstanceOf(Registry::class, $registry->factoryClasses());
    }

    public function testFactoryClassesCustomRegistry(): void
    {
        $customRegistry = new Registry();

        $registry = new ContainerRegistry(factoryClasses: $customRegistry);

        $this->assertSame($customRegistry, $registry->factoryClasses());
    }

    public function testRequestedReturnsRegistry(): void
    {
        $registry = new ContainerRegistry();

        $this->assertInstanceOf(Registry::class, $registry->requested());
    }

    public function testRequestedReturnsCustomRegistry(): void
    {
        $customRegistry = new Registry();

        $registry = new ContainerRegistry(requested: $customRegistry);

        $this->assertSame($customRegistry, $registry->requested());
    }
}
