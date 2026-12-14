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

## Explicit by design

Each service is created by a factory: plain PHP that you write, read and test like the rest of your code. There is no
magic to learn or work around.

- **Easy to follow.** To see how a service is made, open its factory. You can search for it, set a breakpoint in it and
  step through it.
- **Easy to test.** A factory is a function or a class. A test can [call it directly](factories.md#test-a-factory) and
  check what it returns.
- **Predictable.** A service is available because you registered it, and it is made exactly as its factory says.
- **Ready to grow.** Services are created only when they are needed, and [providers](configuration.md) keep them in
  organised groups, whether you have ten or a thousand.
- **Lightweight.** There is one dependency, `psr/container`, and nothing to compile or generate.

You connect your services yourself, rather than having the container work it out from constructor types (autowiring).
That takes a few more lines, and in return the whole setup is there for you to read.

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
