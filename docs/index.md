---
title: Home
nav_order: 1
---

# ARP Container

ARP Container is a lightweight [PSR-11](https://www.php-fig.org/psr/psr-11/) dependency injection container for PHP 8.4
and newer. You tell it how each service is made, and it creates the service when it is first needed.

```php
use Arp\Container\Container;

$container = new Container();

$container->set('greeting', 'Hello');
$container->setFactory(
    'message',
    static fn (Container $container): string => $container->get('greeting') . ', world',
);

assert('Hello, world' === $container->get('message'));
```

## Is it right for your project?

**There is no autowiring.** The container never reads constructor types or guesses how to create a class. Every service
is registered by you, so you can always find the code that creates it.

It suits libraries, small applications and frameworks that prefer explicit factories. If you want services to be
discovered and connected automatically, choose a container with autowiring.

## Guide

- [Getting started](getting-started.md): install the package and create your first service.
- [Services](services.md): store, replace and remove values.
- [Factories](factories.md): create services when they are needed.
- [Shared and fresh services](shared-and-fresh-services.md): choose between `get()` and `build()`.
- [Aliases](aliases.md): give a service another name.
- [Configuration and providers](configuration.md): register services from an array or a class.
- [Error handling](error-handling.md): understand failures and find their cause.
- [Custom registries](custom-registries.md): look inside the container or change how it stores definitions.
- [API reference](api-reference.md): every public method.
- [Upgrading](upgrading.md): move from `0.1` to `1.x`.

Read the examples on each page as one PHP file, from top to bottom. They use `assert()` to show what is true at that
point, and the test suite runs them all.
