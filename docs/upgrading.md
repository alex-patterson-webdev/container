---
title: Upgrading
nav_order: 11
---

# Upgrading

## From 1.0 to 1.1

Nothing needs to change. To find mistakes in your configuration earlier, replace `ConfigServiceProvider` with
[`StrictConfigServiceProvider`](configuration.md#refuse-a-configuration-with-mistakes). It refuses
[some configuration](configuration.md#stricter-than-the-provider) that `ConfigServiceProvider` accepts.

## From 0.1 to 1.x

Version `1.0` needs PHP 8.4 and `psr/container` 2. The
[changelog](https://github.com/alex-patterson-webdev/container/blob/master/CHANGELOG.md) lists every change. These are
the ones most likely to need work.

### Register every class

In `0.1`, the container created any class that could be loaded. Now each ID must be registered, or `get()` and `build()`
throw a `NotFoundException`. For classes without constructor arguments, use `ObjectFactory`:

```php
use Arp\Container\Container;
use Arp\Container\Factory\ObjectFactory;

final class HealthCheck
{
}

$container = new Container();
assert(!$container->has(HealthCheck::class));

$container->setFactory(HealthCheck::class, new ObjectFactory());
assert($container->get(HealthCheck::class) instanceof HealthCheck);
```

### Update factories

- `ServiceFactoryInterface::__invoke()` now returns `mixed`. Add a return type to your factories.
- `build()` without options now passes `null` instead of an empty array.
- `ObjectFactory` now passes all options as one array. In `0.1`, each option became a separate constructor argument.

### Update providers

`registerServices()` now receives `ContainerInterface` instead of `Container`. Change the parameter type in your own
providers.

### Update error handling

- Exception messages no longer include the original message. Read it from
  [`getPrevious()`](error-handling.md#a-factory-fails).
- `ConfigServiceProvider` now rejects configuration that is not valid, instead of ignoring some of it.

### Register alias targets first

An alias can no longer point to a class only because the class exists. Register its target first.
