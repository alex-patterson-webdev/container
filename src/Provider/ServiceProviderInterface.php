<?php

declare(strict_types=1);

namespace Arp\Container\Provider;

use Arp\Container\ContainerInterface;
use Arp\Container\Provider\Exception\ServiceProviderException;

interface ServiceProviderInterface
{
    /**
     * @throws ServiceProviderException
     */
    public function registerServices(ContainerInterface $container): void;
}
