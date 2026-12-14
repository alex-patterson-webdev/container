---
title: Custom registries
nav_order: 9
---

# Custom registries

Most applications do not need this page. The container stores its definitions in registries, which you can supply to
look inside the container or to change how definitions are stored.

`ContainerRegistry` groups five of them:

| Registry | Contents |
| --- | --- |
| `services` | Stored values, and results kept by `get()` |
| `factories` | Callable factories |
| `factoryClasses` | Factory class names and their methods |
| `aliases` | Aliases and their targets |
| `requested` | Services being created now, used to detect circles |

## Look inside the container

Create a registry, pass it in and keep a reference to it. Any registry you leave out is created for you:

```php
use Arp\Container\Container;
use Arp\Container\Registry\ContainerRegistry;
use Arp\Container\Registry\Registry;

$services = new Registry();
$container = new Container(containerRegistry: new ContainerRegistry(services: $services));

$container->set('app.name', 'Example');
$container->setFactory('app.started', static fn (): \DateTimeImmutable => new \DateTimeImmutable());

assert(['app.name'] === $services->keys());

$container->get('app.started');

assert(['app.name', 'app.started'] === $services->keys());
```

This is useful in tests and debugging tools, for example to see which services a request created.

## Write a registry

Implement `RegistryInterface` to change the behaviour. This one records each service that is stored, and leaves the rest
to the standard registry:

```php
use Arp\Container\Registry\RegistryInterface;

final class RecordingRegistry implements RegistryInterface
{
    /** @var list<string> */
    public array $stored = [];

    public function __construct(private readonly RegistryInterface $registry = new Registry())
    {
    }

    public function set(string $key, mixed $value): void
    {
        $this->stored[] = $key;
        $this->registry->set($key, $value);
    }

    public function has(string $key): bool
    {
        return $this->registry->has($key);
    }

    public function get(string $key): mixed
    {
        return $this->registry->get($key);
    }

    public function remove(string $key): void
    {
        $this->registry->remove($key);
    }

    public function clear(): void
    {
        $this->registry->clear();
    }

    public function keys(): array
    {
        return $this->registry->keys();
    }

    public function all(): array
    {
        return $this->registry->all();
    }

    public function isEmpty(): bool
    {
        return $this->registry->isEmpty();
    }

    public function count(): int
    {
        return $this->registry->count();
    }

    public function getIterator(): \Traversable
    {
        return $this->registry->getIterator();
    }
}
```

```php
$recorder = new RecordingRegistry();
$container = new Container(containerRegistry: new ContainerRegistry(services: $recorder));

$container->set('first', 1);
$container->set('second', 2);

assert(['first', 'second'] === $recorder->stored);
```

`has()` must return `true` for a stored `null`. The container relies on this to tell a `null` service from a missing
one.
