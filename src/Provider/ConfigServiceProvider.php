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

    public function __construct(private readonly array $config)
    {
    }

    /**
     * @param ContainerInterface $container
     *
     * @throws ServiceProviderException
     */
    public function registerServices(ContainerInterface $container): void
    {
        if (isset($this->config[self::SERVICES]) && is_array($this->config[self::SERVICES])) {
            foreach ($this->config[self::SERVICES] as $id => $service) {
                $container->set($id, $service);
            }
        }

        if (isset($this->config[self::FACTORIES]) && is_array($this->config[self::FACTORIES])) {
            $this->registerFactories($container, $this->config[self::FACTORIES]);
        }

        if (isset($this->config[self::ALIASES]) && is_array($this->config[self::ALIASES])) {
            $this->registerAliases($container, $this->config[self::ALIASES]);
        }
    }

    /**
     * @throws ServiceProviderException
     */
    private function registerFactories(ContainerInterface $container, array $factories): void
    {
        foreach ($factories as $id => $factory) {
            if (is_array($factory)) {
                $this->registerArrayFactory($container, $id, $factory);
                continue;
            }

            if (is_string($factory)) {
                $container->setFactoryClass($id, $factory);
                continue;
            }

            $this->registerFactory($container, $id, $factory);
        }
    }

    /**
     * @throws ServiceProviderException
     */
    private function registerArrayFactory(ContainerInterface $container, string $id, array $config): void
    {
        if (is_callable($config)) {
            $this->registerFactory($container, $id, $config);
            return;
        }

        if (!isset($config[0])) {
            throw new ServiceProviderException(
                sprintf('Failed to register service \'%s\': The provided array configuration is invalid', $id),
            );
        }

        if (is_string($config[0])) {
            $container->setFactoryClass($id, $config[0], $config[1] ?? '__invoke');
            return;
        }

        throw new ServiceProviderException(
            sprintf('Failed to register service \'%s\': The factory provided is not callable', $id),
        );
    }

    /**
     * @throws ServiceProviderException
     */
    private function registerFactory(
        ContainerInterface $container,
        string $serviceName,
        object|callable $factory,
        ?string $methodName = null
    ): void {
        $methodName ??= '__invoke';

        if (!is_callable($factory) && !$factory instanceof \Closure) {
            $factory = [$factory, $methodName];
        }

        if (!is_callable($factory)) {
            throw new ServiceProviderException(
                sprintf('Failed to register service \'%s\': The factory provided is not callable', $serviceName),
            );
        }

        try {
            $container->setFactory($serviceName, $factory);
        } catch (ContainerException $e) {
            throw new ServiceProviderException(
                sprintf('Failed to set factory for service \'%s\': %s', $serviceName, $e->getMessage()),
                $e->getCode(),
                $e,
            );
        }
    }

    /**
     * @throws ServiceProviderException
     */
    private function registerAliases(ContainerInterface $container, array $aliases): void
    {
        foreach ($aliases as $aliasName => $serviceName) {
            try {
                $container->setAlias($aliasName, $serviceName);
            } catch (ContainerException $e) {
                throw new ServiceProviderException(
                    sprintf(
                        'Failed to register alias \'%s\' for service \'%s\': %s',
                        $aliasName,
                        $serviceName,
                        $e->getMessage()
                    ),
                    $e->getCode(),
                    $e,
                );
            }
        }
    }
}
