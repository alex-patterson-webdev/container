---
title: Services
nav_order: 3
---

# Services

A service is any PHP value that the container holds under an ID. IDs are strings.

## Store a value

`set()` stores a value that already exists. It accepts objects, strings, numbers, arrays, closures and `null`:

```php
use Arp\Container\Container;

$container = new Container();

$container->set('app.name', 'Example');
$container->set('app.debug', false);
$container->set('app.region', null);

assert('Example' === $container->get('app.name'));
assert(false === $container->get('app.debug'));
```

`null` is a real value, so a service that contains it exists:

```php
assert($container->has('app.region'));
assert(null === $container->get('app.region'));
```

A stored closure is returned as it is. To have the container call it, register it as a [factory](factories.md).

## Choose an ID

Use a class or interface name for a service that has one main implementation, and a descriptive name for anything else:

```php
interface Clock
{
    public function now(): \DateTimeImmutable;
}

final class SystemClock implements Clock
{
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable();
    }
}

$container->set(Clock::class, new SystemClock());

assert($container->get(Clock::class) instanceof SystemClock);
```

A class name is only an ID. The container does not offer a class because it exists:

```php
assert(class_exists(SystemClock::class));
assert(!$container->has(SystemClock::class));
```

## Check that a service exists

`has()` returns `true` when an ID has a value, a factory or a working alias. It does not create the service, so a
factory can still fail when you call `get()`.

## Replace a service

Each ID has one definition. Registering it again replaces the previous definition, whatever kind it was:

```php
$container->setFactory('app.name', static fn (): string => 'From a factory');
assert('From a factory' === $container->get('app.name'));

$container->set('app.name', 'From a value');
assert('From a value' === $container->get('app.name'));
```

Services that were already created keep what they were given. Replacing `app.name` does not change an object that has
already received the old value.

## Remove a service

`remove()` deletes the definition and any stored result. Removing an ID that does not exist does nothing:

```php
$container->remove('app.name');
$container->remove('app.name');

assert(!$container->has('app.name'));
```

## Chain calls

Methods that register or remove services return the container:

```php
$container
    ->set('database.host', 'localhost')
    ->set('database.port', 5432);

assert(5432 === $container->get('database.port'));
```
