---
title: API reference
nav_order: 10
---

# API reference

## Container

`Arp\Container\Container` implements `Arp\Container\ContainerInterface`, which extends
`Psr\Container\ContainerInterface`. Type-hint one of the interfaces in your own code, because the class is final.

### Create a container

| Constructor argument | Purpose |
| --- | --- |
| `?ServiceProviderInterface $serviceProvider = null` | A [provider](configuration.md) to apply at once |
| `?ContainerRegistryInterface $containerRegistry = null` | [Custom registries](custom-registries.md) |

### Use services

| Method | Purpose |
| --- | --- |
| `has(string $id): bool` | Check that an ID is registered, without creating the service |
| `get(string $id): mixed` | Get the shared service |
| `build(string $id, ?array $arguments = null): mixed` | Create a new service, with options for its factory |

### Register services

These methods return the container. Each one replaces any earlier definition of the same ID.

| Method | Purpose |
| --- | --- |
| `set(string $id, mixed $service)` | Store a value |
| `setFactory(string $id, mixed $factory)` | Register a callable, or the name of a factory class |
| `setFactoryClass(string $id, string $factoryClass, ?string $method = null)` | Register a factory class, and optionally its method |
| `setAlias(string $alias, string $id)` | Add another ID for a registered service |
| `remove(string $id)` | Remove a definition, if there is one |

### Apply a provider

| Method | Purpose |
| --- | --- |
| `configure(ServiceProviderInterface $serviceProvider): void` | Let a provider register its services |

## Register an array

Both providers are in the `Arp\Container\Provider` namespace, and take the array in their constructor.

| Class | Purpose |
| --- | --- |
| `ConfigServiceProvider` | [Register the array](configuration.md#use-an-array) |
| `StrictConfigServiceProvider` | [Register it only when it has no mistakes](configuration.md#refuse-a-configuration-with-mistakes) |

## Check a configuration

`Arp\Container\Provider\ServiceDefinitionValidator` finds mistakes in the array for `ConfigServiceProvider`. See
[Check a configuration](configuration.md#check-a-configuration).

| Method | Purpose |
| --- | --- |
| `validateDefinitions(array $config): array` | Check each definition on its own |
| `validateAliases(array $config, ?callable $isRegistered = null): array` | Check the aliases against all definitions |

Both return a list of `Arp\Container\Provider\ServiceDefinitionViolation`, which has the properties `code`, `section`,
`position` and `message`.

## Interfaces to implement

| Interface | Method | Guide |
| --- | --- | --- |
| `Arp\Container\Factory\ServiceFactoryInterface` | `__invoke(ContainerInterface $container, string $name, ?array $options = null): mixed` | [Factories](factories.md) |
| `Arp\Container\Provider\ServiceProviderInterface` | `registerServices(ContainerInterface $container): void` | [Configuration and providers](configuration.md) |
| `Arp\Container\Registry\RegistryInterface` | Several | [Custom registries](custom-registries.md) |

## Exceptions

See [Error handling](error-handling.md) for when each exception is thrown.
