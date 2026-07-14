<?php

declare(strict_types=1);

namespace Arp\Container;

use Arp\Container\Exception\ContainerException;
use Arp\Container\Exception\InvalidArgumentException;
use Arp\Container\Exception\NotFoundException;
use Arp\Container\Provider\ServiceProviderInterface;

interface ContainerInterface extends \Psr\Container\ContainerInterface
{
    public function set(string $id, mixed $service): self;

    /**
     * @throws InvalidArgumentException If the provided factory is not string or callable
     */
    public function setFactory(string $id, mixed $factory): self;

    public function setFactoryClass(string $id, string $factoryClass, ?string $method = null): self;

    /**
     * @throws InvalidArgumentException
     */
    public function setAlias(string $alias, string $id): self;

    public function remove(string $id): self;

    /**
     * @param array<array-key, mixed>|null $arguments
     *
     * @throws ContainerException
     * @throws NotFoundException
     */
    public function build(string $id, ?array $arguments = null): mixed;

    /**
     * @throws ContainerException
     */
    public function configure(ServiceProviderInterface $serviceProvider): void;
}
