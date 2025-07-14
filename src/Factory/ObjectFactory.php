<?php

declare(strict_types=1);

namespace Arp\Container\Factory;

use Arp\Container\Factory\Exception\ServiceFactoryException;
use Psr\Container\ContainerInterface;

final class ObjectFactory implements ServiceFactoryInterface
{
    /**
     * @throws ServiceFactoryException
     */
    public function __invoke(ContainerInterface $container, string $name, ?array $options = null): object
    {
        if (!class_exists($name, true)) {
            throw new ServiceFactoryException(
                sprintf(
                    'Unable to create a new object from requested service \'%s\': '
                    . 'The service name does not resolve to a valid class name',
                    $name
                )
            );
        }

        return (null === $options) ? new $name() : new $name(...$options);
    }
}
