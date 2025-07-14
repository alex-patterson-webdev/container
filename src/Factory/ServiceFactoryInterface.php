<?php

declare(strict_types=1);

namespace Arp\Container\Factory;

use Arp\Container\Factory\Exception\ServiceFactoryException;
use Psr\Container\ContainerInterface;

interface ServiceFactoryInterface
{
    /**
     * @throws ServiceFactoryException
     */
    public function __invoke(ContainerInterface $container, string $name, ?array $options = null);
}
