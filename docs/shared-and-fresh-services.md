---
title: Shared and fresh services
nav_order: 5
---

# Shared and fresh services

The container can give every caller the same service, or create a new one each time.

| | `get()` | `build()` |
| --- | --- | --- |
| Result | The same one every time | A new one every time |
| Options for the factory | No, it receives `null` | Yes |
| Works with a value from `set()` | Yes | No |
| Keeps the result | Yes | No |

## Share a service

`get()` runs the factory once and keeps the result:

```php
use Arp\Container\Container;

final class Report
{
    public function __construct(public readonly string $title = 'Untitled')
    {
    }
}

$container = new Container();
$container->setFactory(
    Report::class,
    static fn (Container $container, string $name, ?array $options = null): Report => new Report(
        $options['title'] ?? 'Untitled',
    ),
);

$shared = $container->get(Report::class);

assert($shared === $container->get(Report::class));
```

`null` is kept too. A factory that returns `null` is not called again by `get()`.

## Create a fresh service

`build()` runs the factory every time, and does not touch the shared service:

```php
$sales = $container->build(Report::class, ['title' => 'Sales']);
$stock = $container->build(Report::class, ['title' => 'Stock']);

assert('Sales' === $sales->title);
assert($sales !== $stock);
assert($shared === $container->get(Report::class));
```

Only the requested service is new. If its factory calls `get()` for other services, it receives the shared ones.

## Values cannot be built

A value stored with `set()` has no factory, so `build()` cannot create another one:

```php
use Psr\Container\NotFoundExceptionInterface;

$container->set('app.name', 'Example');

try {
    $container->build('app.name');
    assert(false);
} catch (NotFoundExceptionInterface $e) {
    assert("Unable to build service 'app.name': No valid factory could be found" === $e->getMessage());
}
```
