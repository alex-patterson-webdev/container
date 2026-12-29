---
title: Error handling
nav_order: 8
---

# Error handling

Failures in `get()`, `build()` and `configure()` use the PSR-11 exception interfaces, so you can handle them without
depending on this package's own classes.

| Situation | Exception | PSR-11 interface |
| --- | --- | --- |
| The ID is not registered | `NotFoundException` | `NotFoundExceptionInterface` |
| A factory fails | `ContainerException` | `ContainerExceptionInterface` |
| A service needs another that is not registered | `ContainerException` | `ContainerExceptionInterface` |
| Services or aliases depend on each other in a circle | `CircularDependencyException` | `ContainerExceptionInterface` |
| A provider fails | `ContainerException` | `ContainerExceptionInterface` |
| A factory or alias is not valid when registered | `InvalidArgumentException` | `ContainerExceptionInterface` |

The package's exceptions are in the `Arp\Container\Exception` namespace. `NotFoundExceptionInterface` extends
`ContainerExceptionInterface`, so catch it first if you need to tell them apart.

## A service is not registered

```php
use Arp\Container\Container;
use Psr\Container\NotFoundExceptionInterface;

$container = new Container();

try {
    $container->get('missing');
    assert(false);
} catch (NotFoundExceptionInterface $e) {
    assert("Service 'missing' could not be found registered with the container" === $e->getMessage());
}
```

## A factory fails

The container's message names the service but leaves out the original message, which may contain private details such as
a password. The original exception is available from `getPrevious()`:

```php
use Psr\Container\ContainerExceptionInterface;

$container->setFactory('orders', static function (): never {
    throw new \RuntimeException('Cannot connect as admin', 1045);
});

try {
    $container->get('orders');
    assert(false);
} catch (ContainerExceptionInterface $e) {
    assert("The service 'orders' could not be created" === $e->getMessage());
    assert('Cannot connect as admin' === $e->getPrevious()?->getMessage());
}
```

Log the previous exception, but do not show it to visitors.

Nothing is stored when a factory fails, so the next call to `get()` tries again.

### Database error codes

`getCode()` returns the original code if it is an integer, and `0` if it is not. `PDOException` uses text codes for SQL
errors, so read them from the previous exception:

```php
$container->setFactory('report', static function (): never {
    $error = new class ('Table not found') extends \PDOException {
        protected $code = '42S02';
    };

    throw $error;
});

try {
    $container->get('report');
    assert(false);
} catch (ContainerExceptionInterface $e) {
    assert(0 === $e->getCode());
    assert('42S02' === $e->getPrevious()?->getCode());
}
```

## A dependency fails

If a service needs another that is not registered, you receive a `ContainerException` for the service you asked for. The
previous exception names the missing one:

```php
$container->setFactory('invoice', static fn (Container $container): mixed => $container->get('tax.rates'));

try {
    $container->get('invoice');
    assert(false);
} catch (ContainerExceptionInterface $e) {
    assert(!$e instanceof NotFoundExceptionInterface);
    assert("The service 'invoice' could not be created" === $e->getMessage());
    assert($e->getPrevious() instanceof NotFoundExceptionInterface);
}
```

If the other service is registered but its factory fails, its exception is passed on unchanged. The message then names
the service that really failed:

```php
$container->setFactory('dashboard', static fn (Container $container): mixed => $container->get('orders'));

try {
    $container->get('dashboard');
    assert(false);
} catch (ContainerExceptionInterface $e) {
    assert("The service 'orders' could not be created" === $e->getMessage());
}
```

## Services depend on each other

```php
use Arp\Container\Exception\CircularDependencyException;

$container->setFactory('chicken', static fn (Container $container): mixed => $container->get('egg'));
$container->setFactory('egg', static fn (Container $container): mixed => $container->get('chicken'));

try {
    $container->get('chicken');
    assert(false);
} catch (CircularDependencyException $e) {
    assert(str_ends_with($e->getMessage(), 'The dependency graph includes chicken,egg'));
}
```

To fix it, move the part that both services need into a third service.

## A provider fails

`configure()` and the `Container` constructor wrap any failure in a `ContainerException`:

```php
use Arp\Container\Provider\ConfigServiceProvider;
use Arp\Container\Provider\Exception\ServiceProviderException;

try {
    $container->configure(new ConfigServiceProvider(['aliases' => ['mailer' => 'missing']]));
    assert(false);
} catch (ContainerExceptionInterface $e) {
    assert($e->getPrevious() instanceof ServiceProviderException);
}
```

With `StrictConfigServiceProvider`, the message of the previous exception lists the mistakes. See
[Refuse a configuration with mistakes](configuration.md#refuse-a-configuration-with-mistakes).

If you call `registerServices()` on the provider yourself, you receive the `ServiceProviderException` directly. It does
not implement the PSR-11 interfaces.
