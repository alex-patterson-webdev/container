<?php

declare(strict_types=1);

namespace Arp\Container\Factory;

use Arp\Container\ContainerInterface;
use Arp\Container\Factory\Exception\ServiceFactoryException;

interface ServiceFactoryInterface
{
    /**
     * @param array<array-key, mixed>|null $options
     *
     * @throws ServiceFactoryException
     */
    public function __invoke(ContainerInterface $container, string $name, ?array $options = null): mixed;
}
