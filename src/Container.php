<?php

declare(strict_types=1);

namespace Arp\Container;

use Arp\Container\Exception\CircularDependencyException;
use Arp\Container\Exception\ContainerException;
use Arp\Container\Exception\InvalidArgumentException;
use Arp\Container\Exception\NotFoundException;
use Arp\Container\Factory\ObjectFactory;
use Arp\Container\Factory\ServiceFactoryInterface;
use Arp\Container\Provider\Exception\ServiceProviderException;
use Arp\Container\Provider\ServiceProviderInterface;
use Arp\Container\Registry\ContainerRegistry;
use Arp\Container\Registry\ContainerRegistryInterface;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

final class Container implements ContainerInterface
{
    private ContainerRegistryInterface $registry;

    /**
     * @throws ContainerException
     */
    public function __construct(
        ?ServiceProviderInterface $serviceProvider = null,
        ?ContainerRegistryInterface $containerRegistry = null,
    ) {
        $this->registry = $containerRegistry ?? new ContainerRegistry();

        if (null !== $serviceProvider) {
            $this->configure($serviceProvider);
        }
    }

    public function has(string $id): bool
    {
        $registry = $this->registry;

        if ($registry->aliases()->has($id)) {
            try {
                $id = $this->resolveAlias($id);
            } catch (ContainerExceptionInterface) {
                return true;
            }
        }

        return $registry->services()->has($id)
            || $registry->factories()->has($id)
            || $registry->factoryClasses()->has($id)
            || class_exists($id, true);
    }

    /**
     * @throws CircularDependencyException
     * @throws NotFoundException
     * @throws ContainerExceptionInterface
     */
    public function get(string $id): mixed
    {
        $registry = $this->registry;

        $id = $this->resolveAlias($id);

        if ($registry->services()->has($id)) {
            return $registry->services()->get($id);
        }

        return $this->createService($id, null, true);
    }

    /**
     * @param array<array-key, mixed>|null $arguments
     *
     * @throws NotFoundException
     * @throws ContainerExceptionInterface
     */
    public function build(string $id, ?array $arguments = null): mixed
    {
        $registry = $this->registry;

        $id = $this->resolveAlias($id);

        return $this->createService($id, $arguments, false);
    }

    public function set(string $id, mixed $service): self
    {
        $this->clearDefinition($id);
        $this->registry->services()->set($id, $service);
        return $this;
    }

    /**
     * @throws InvalidArgumentException
     */
    public function setFactory(string $id, mixed $factory): self
    {
        if (is_string($factory)) {
            return $this->setFactoryClass($id, $factory);
        }

        if (!is_callable($factory)) {
            throw new InvalidArgumentException(
                sprintf(
                    'The \'factory\' argument must be of type \'string\' or \'callable\';'
                    . '\'%s\' provided for service \'%s\'',
                    get_debug_type($factory),
                    $id,
                ),
            );
        }

        $this->clearDefinition($id);
        $this->registry->factories()->set($id, $factory);
        return $this;
    }

    public function setFactoryClass(string $id, string $factoryClass, ?string $method = null): self
    {
        $this->clearDefinition($id);
        $this->registry->factoryClasses()->set($id, [$factoryClass, $method ?? '__invoke']);
        return $this;
    }

    /**
     * @throws InvalidArgumentException
     */
    public function setAlias(string $alias, string $id): self
    {
        if ($alias === $id) {
            throw new InvalidArgumentException(
                sprintf('Unable to configure alias \'%s\' with identical service name \'%s\'', $alias, $id)
            );
        }

        if (!$this->has($id)) {
            throw new InvalidArgumentException(
                sprintf('Unable to configure alias \'%s\' for unknown service \'%s\'', $alias, $id)
            );
        }

        $this->assertAliasNotCircular($alias, $id);
        $this->clearDefinition($alias);
        $this->registry->aliases()->set($alias, $id);
        return $this;
    }

    public function remove(string $id): self
    {
        $this->clearDefinition($id);
        return $this;
    }

    /**
     * @param array<array-key, mixed>|null $options
     *
     * @throws ContainerExceptionInterface
     */
    private function invokeFactory(callable $factory, string $id, ?array $options = null): mixed
    {
        try {
            return $factory($this, $id, $options);
        } catch (NotFoundExceptionInterface $e) {
            throw $this->createFactoryException($id, $e);
        } catch (ContainerExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw $this->createFactoryException($id, $e);
        }
    }

    /**
     * @param array<array-key, mixed>|null $options
     *
     * @throws CircularDependencyException
     * @throws NotFoundException
     * @throws ContainerExceptionInterface
     */
    private function createService(string $id, ?array $options, bool $shared): mixed
    {
        $requested = $this->registry->requested();

        if ($requested->has($id)) {
            throw new CircularDependencyException(
                sprintf(
                    'A circular dependency has been detected for service \'%s\'. The dependency graph includes %s',
                    $id,
                    implode(',', $requested->keys()),
                ),
            );
        }

        $requested->set($id, true);

        try {
            try {
                $factory = $this->resolveFactory($id);
            } catch (NotFoundExceptionInterface $e) {
                throw $this->createFactoryException($id, $e);
            }

            if (null === $factory) {
                throw new NotFoundException(
                    $shared
                        ? sprintf('Service \'%s\' could not be found registered with the container', $id)
                        : sprintf('Unable to build service \'%s\': No valid factory could be found', $id),
                );
            }

            $service = $this->invokeFactory($factory, $id, $options);

            if ($shared) {
                $this->registry->services()->set($id, $service);
            }

            return $service;
        } finally {
            $requested->remove($id);
        }
    }

    private function createFactoryException(string $id, \Throwable $previous): ContainerException
    {
        return new ContainerException(
            sprintf('The service \'%s\' could not be created', $id),
            $previous->getCode(),
            $previous,
        );
    }

    /**
     * @throws CircularDependencyException
     * @throws ContainerException
     */
    private function resolveAlias(string $id): string
    {
        $aliases = $this->registry->aliases();
        $resolvedId = $id;
        $path = [];

        while ($aliases->has($resolvedId)) {
            if (in_array($resolvedId, $path, true)) {
                $path[] = $resolvedId;

                throw new CircularDependencyException(
                    sprintf(
                        'A circular alias dependency has been detected for alias \'%s\'. The alias graph includes %s',
                        $id,
                        implode(',', $path),
                    ),
                );
            }

            $path[] = $resolvedId;
            $target = $aliases->get($resolvedId);

            if (!is_string($target)) {
                throw new ContainerException(
                    sprintf('Alias \'%s\' has an invalid target definition', $resolvedId),
                );
            }

            $resolvedId = $target;
        }

        return $resolvedId;
    }

    /**
     * @throws InvalidArgumentException
     */
    private function assertAliasNotCircular(string $alias, string $id): void
    {
        $aliases = $this->registry->aliases();
        $path = [$alias];
        $target = $id;

        while (true) {
            if (in_array($target, $path, true)) {
                $path[] = $target;

                throw new InvalidArgumentException(
                    sprintf(
                        'Unable to configure circular alias \'%s\'. The alias graph includes %s',
                        $alias,
                        implode(',', $path),
                    ),
                );
            }

            $path[] = $target;

            if (!$aliases->has($target)) {
                return;
            }

            $nextTarget = $aliases->get($target);

            if (!is_string($nextTarget)) {
                throw new InvalidArgumentException(
                    sprintf('Unable to configure alias \'%s\': Alias \'%s\' has an invalid target', $alias, $target),
                );
            }

            $target = $nextTarget;
        }
    }

    private function clearDefinition(string $id): void
    {
        $registry = $this->registry;

        $registry->aliases()->remove($id);
        $registry->services()->remove($id);
        $registry->factories()->remove($id);
        $registry->factoryClasses()->remove($id);
    }

    /**
     * @throws ContainerExceptionInterface
     */
    private function resolveFactory(string $id): ?callable
    {
        $registry = $this->registry;

        $factory = null;
        if ($registry->factories()->has($id)) {
            $factory = $registry->factories()->get($id);
        } elseif ($registry->factoryClasses()->has($id)) {
            $factoryClass = $registry->factoryClasses()->get($id);

            if (is_string($factoryClass)) {
                $factory = $this->resolveFactoryClass($id, $factoryClass, null);
            } elseif (is_array($factoryClass)) {
                $factoryClassName = $factoryClass[0] ?? null;
                $methodName = $factoryClass[1] ?? null;

                if (!is_string($factoryClassName) || (null !== $methodName && !is_string($methodName))) {
                    throw new ContainerException(
                        sprintf('Factory class definition for service \'%s\' is invalid', $id),
                    );
                }

                $factory = $this->resolveFactoryClass($id, $factoryClassName, $methodName);
            } else {
                throw new ContainerException(
                    sprintf('Factory class definition for service \'%s\' is invalid', $id),
                );
            }
        } elseif (class_exists($id, true)) {
            $factory = $this->createObjectFactory();
        }

        if (null !== $factory && !is_callable($factory)) {
            throw new ContainerException(sprintf('Factory registered for service \'%s\', must be callable', $id));
        }

        return $factory;
    }

    /**
     * @return array{object|string, string}
     *
     * @throws ContainerExceptionInterface
     */
    private function resolveFactoryClass(string $id, string $factoryClassName, ?string $methodName): array
    {
        if ($factoryClassName === $id) {
            throw new CircularDependencyException(
                sprintf('A circular configuration dependency was detected for service \'%s\'', $id),
            );
        }

        if (!$this->has($factoryClassName)) {
            if (!class_exists($factoryClassName, true)) {
                throw new ContainerException(
                    sprintf(
                        'Failed to create the factory for service \'%s\': The factory class \'%s\' could not be found',
                        $id,
                        $factoryClassName,
                    )
                );
            }
            $this->setFactory($factoryClassName, $this->createObjectFactory());
        }

        $factory = $this->get($factoryClassName);

        if (!is_object($factory) && !is_string($factory)) {
            throw new ContainerException(
                sprintf('Factory service \'%s\' for service \'%s\' has an invalid type', $factoryClassName, $id),
            );
        }

        return [$factory, $methodName ?? '__invoke'];
    }

    /**
     * @param ServiceProviderInterface $serviceProvider
     *
     * @throws ContainerException
     */
    public function configure(ServiceProviderInterface $serviceProvider): void
    {
        try {
            $serviceProvider->registerServices($this);
        } catch (ServiceProviderException $e) {
            throw new ContainerException(
                sprintf(
                    'Failed to register services using provider \'%s\': %s',
                    get_class($serviceProvider),
                    $e->getMessage()
                ),
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * @return ServiceFactoryInterface
     */
    private function createObjectFactory(): ServiceFactoryInterface
    {
        return new ObjectFactory();
    }
}
