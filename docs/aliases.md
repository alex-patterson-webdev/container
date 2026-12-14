---
title: Aliases
nav_order: 6
---

# Aliases

An alias is another ID for an existing service. A common use is to choose which implementation an interface refers to.

```php
use Arp\Container\Container;

interface Logger
{
}

final class FileLogger implements Logger
{
}

$container = new Container();
$container->setFactory('logger.file', static fn (): FileLogger => new FileLogger());
$container->setAlias(Logger::class, 'logger.file');

assert($container->get(Logger::class) === $container->get('logger.file'));
```

The factory receives the ID of the real service, `logger.file`, and not the alias. Options given to `build()` are passed
on as usual.

## Register the target first

`setAlias()` throws an exception if the target does not exist yet:

```php
use Arp\Container\Exception\InvalidArgumentException;

try {
    $container->setAlias('cache', 'cache.redis');
    assert(false);
} catch (InvalidArgumentException $e) {
    assert("Unable to configure alias 'cache' for unknown service 'cache.redis'" === $e->getMessage());
}
```

## Point an alias at another alias

```php
$container->setAlias('logger', Logger::class);

assert($container->get('logger') === $container->get('logger.file'));
```

An alias that would lead back to itself is refused:

```php
try {
    $container->setAlias(Logger::class, 'logger');
    assert(false);
} catch (InvalidArgumentException $e) {
    assert(str_contains($e->getMessage(), 'circular alias'));
}
```

## Remove or replace a target

If the target is removed, its aliases stop working until the target is registered again:

```php
$container->remove('logger.file');
assert(!$container->has('logger'));

$container->set('logger.file', new FileLogger());
assert($container->has('logger'));
```

Removing an alias does not remove its target. Registering a value or a factory under the alias's ID replaces the alias.
