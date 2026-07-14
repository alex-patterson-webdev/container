<?php

declare(strict_types=1);

namespace Arp\Container\Provider;

use Arp\Container\ContainerInterface;
use Arp\Container\Exception\ContainerException;
use Arp\Container\Provider\Exception\ServiceProviderException;

final class ConfigServiceProvider implements ServiceProviderInterface
{
    public const ALIASES = 'aliases';
    public const FACTORIES = 'factories';
    public const SERVICES = 'services';

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(private readonly array $config)
    {
    }

    /**
     * @throws ServiceProviderException
     */
    public function registerServices(ContainerInterface $container): void
    {
        $services = $this->section(self::SERVICES);

        if (null !== $services) {
            foreach ($services as $id => $service) {
                $serviceId = $this->identifier($id, 'service', self::SERVICES);

                try {
                    $container->set($serviceId, $service);
                } catch (ContainerException $e) {
                    throw new ServiceProviderException(
                        sprintf('Failed to register service \'%s\': %s', $serviceId, $e->getMessage()),
                        $e->getCode(),
                        $e,
                    );
                }
            }
        }

        $factories = $this->section(self::FACTORIES);

        if (null !== $factories) {
            $this->registerFactories($container, $factories);
        }

        $aliases = $this->section(self::ALIASES);

        if (null !== $aliases) {
            $this->registerAliases($container, $aliases);
        }
    }

    /**
     * @param array<array-key, mixed> $factories
     *
     * @throws ServiceProviderException
     */
    private function registerFactories(ContainerInterface $container, array $factories): void
    {
        foreach ($factories as $id => $factory) {
            $serviceId = $this->identifier($id, 'service', self::FACTORIES);

            if (is_array($factory)) {
                $this->registerArrayFactory($container, $serviceId, $factory);
                continue;
            }

            if (is_string($factory)) {
                $this->registerFactoryClass($container, $serviceId, $factory);
                continue;
            }

            $this->registerFactory($container, $serviceId, $factory);
        }
    }

    /**
     * @param array<array-key, mixed> $config
     *
     * @throws ServiceProviderException
     */
    private function registerArrayFactory(ContainerInterface $container, string $id, array $config): void
    {
        if (is_callable($config)) {
            $this->registerFactory($container, $id, $config);
            return;
        }

        if (!array_key_exists(0, $config)) {
            throw new ServiceProviderException(
                sprintf('Failed to register service \'%s\': The provided array configuration is invalid', $id),
            );
        }

        if (!is_string($config[0])) {
            throw new ServiceProviderException(
                sprintf('Failed to register service \'%s\': The factory provided is not callable', $id),
            );
        }

        $method = $config[1] ?? '__invoke';

        if (!is_string($method)) {
            throw new ServiceProviderException(
                sprintf('Failed to register service \'%s\': The factory method must be a string', $id),
            );
        }

        $this->registerFactoryClass($container, $id, $config[0], $method);
    }

    /**
     * @throws ServiceProviderException
     */
    private function registerFactory(ContainerInterface $container, string $id, mixed $factory): void
    {
        if (!is_callable($factory)) {
            throw new ServiceProviderException(
                sprintf('Failed to register service \'%s\': The factory provided is not callable', $id),
            );
        }

        try {
            $container->setFactory($id, $factory);
        } catch (ContainerException $e) {
            throw new ServiceProviderException(
                sprintf('Failed to set factory for service \'%s\': %s', $id, $e->getMessage()),
                $e->getCode(),
                $e,
            );
        }
    }

    /**
     * @throws ServiceProviderException
     */
    private function registerFactoryClass(
        ContainerInterface $container,
        string $id,
        string $factoryClass,
        ?string $method = null,
    ): void {
        try {
            if (null === $method) {
                $container->setFactoryClass($id, $factoryClass);
            } else {
                $container->setFactoryClass($id, $factoryClass, $method);
            }
        } catch (ContainerException $e) {
            throw new ServiceProviderException(
                sprintf('Failed to set factory for service \'%s\': %s', $id, $e->getMessage()),
                $e->getCode(),
                $e,
            );
        }
    }

    /**
     * @param array<array-key, mixed> $aliases
     *
     * @throws ServiceProviderException
     */
    private function registerAliases(ContainerInterface $container, array $aliases): void
    {
        foreach ($aliases as $alias => $id) {
            $aliasId = $this->identifier($alias, 'alias', self::ALIASES);
            $serviceId = $this->identifier($id, 'service', self::ALIASES);

            try {
                $container->setAlias($aliasId, $serviceId);
            } catch (ContainerException $e) {
                throw new ServiceProviderException(
                    sprintf(
                        'Failed to register alias \'%s\' for service \'%s\': %s',
                        $aliasId,
                        $serviceId,
                        $e->getMessage(),
                    ),
                    $e->getCode(),
                    $e,
                );
            }
        }
    }

    /**
     * @return array<array-key, mixed>|null
     *
     * @throws ServiceProviderException
     */
    private function section(string $name): ?array
    {
        if (!array_key_exists($name, $this->config)) {
            return null;
        }

        $section = $this->config[$name];

        if (!is_array($section)) {
            throw new ServiceProviderException(sprintf("The '%s' configuration must be an array", $name));
        }

        return $section;
    }

    /**
     * @throws ServiceProviderException
     */
    private function identifier(mixed $id, string $kind, string $section): string
    {
        if (!is_string($id)) {
            throw new ServiceProviderException(
                sprintf(
                    "Invalid %s identifier in '%s': expected string, %s provided",
                    $kind,
                    $section,
                    get_debug_type($id),
                ),
            );
        }

        return $id;
    }
}
