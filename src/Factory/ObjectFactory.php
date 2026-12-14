<?php

declare(strict_types=1);

namespace Arp\Container\Factory;

use Arp\Container\Factory\Exception\ServiceFactoryException;
use Psr\Container\ContainerInterface;

final class ObjectFactory implements ServiceFactoryInterface
{
    /**
     * @param array<array-key, mixed>|null $options
     *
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

        $reflection = new \ReflectionClass($name);

        if (!$reflection->isInstantiable()) {
            throw new ServiceFactoryException(
                sprintf(
                    'Unable to create a new object from requested service \'%s\': The class is not instantiable',
                    $name,
                ),
            );
        }

        try {
            return null === $options
                ? $reflection->newInstance()
                : $reflection->newInstance($options);
        } catch (\Throwable $e) {
            $code = $e->getCode();

            throw new ServiceFactoryException(
                sprintf('Unable to create a new object from requested service \'%s\'', $name),
                is_int($code) ? $code : 0,
                $e,
            );
        }
    }
}
