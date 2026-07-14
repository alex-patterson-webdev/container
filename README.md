# ARP Container

`alex-patterson-webdev/container` is a small, mutable, factory-first PSR-11 dependency injection container component
library.

It stores shared values, resolves lazy shared factories, builds non-shared values with options, supports aliases and
configuration providers, and reports resolution failures through PSR-11 exception contracts.

This package is independently usable infrastructure. It is not an ARP application module and does not provide module
registration, application bootstrapping, Doctrine or Messenger integration, database access, queues, or
application-specific services.

## Requirements

- PHP 8.4 or newer
- `psr/container` 2.x

## Installation

```bash
composer require alex-patterson-webdev/container
```

## Basic Usage

```php
use Arp\Container\Container;

$container = new Container();
$clock = new DateTimeImmutable();

$container->set('clock', $clock);

if ($container->has('clock')) {
    assert($container->get('clock') === $clock);
}
```

`Container` implements `Arp\Container\ContainerInterface`, which extends
`Psr\Container\ContainerInterface`. Stored services are shared: repeated `get()` calls return the same stored value or
factory result.

Any PHP value is a valid service, including `null`, `false`, zero, an empty string, arrays, resources, callables, and
objects. Service identifiers are strings.

Service availability is explicit. A loadable class name is not a service definition: `has(SomeClass::class)` returns
`false`, while `get(SomeClass::class)` and `build(SomeClass::class)` raise `NotFoundException` until that identifier is
registered through `set()`, `setFactory()`, `setFactoryClass()`, or an equivalent configuration-provider definition.
The container does not perform autowiring, constructor dependency inference, classpath scanning, or implicit object
construction.

## Factories

Register a callable factory with `setFactory()`:

```php
use Arp\Container\Container;
use Arp\Container\ContainerInterface;

$container = new Container();
$container->set('config', ['endpoint' => 'https://example.test']);
$container->setFactory(
    ApiClient::class,
    static function (
        ContainerInterface $container,
        string $requestedName,
        ?array $options,
    ): ApiClient {
        $config = $options ?? $container->get('config');

        return new ApiClient($config);
    },
);

$client = $container->get(ApiClient::class);
```

Factories receive, in order:

1. the ARP container;
2. the resolved target service name; and
3. a nullable options array.

`get()` invokes a factory lazily with `null` options and caches its result. The factory runs once unless its definition
is replaced or removed.

`build()` invokes the factory without reading or replacing a cached shared result:

```php
$client = $container->build(ApiClient::class, [
    'endpoint' => 'https://preview.example.test',
]);
```

Each `build()` call invokes the factory again. Aliases are resolved before invocation, so factories receive the target
service name rather than the alias.

### Factory classes

A factory class or registered factory-service method can be configured lazily:

```php
$container->setFactory(ApiClient::class, ApiClientFactory::class);
$container->setFactoryClass(ApiClient::class, ApiClientFactory::class, 'create');
```

Both calls explicitly define `ApiClient::class`. Factory classes are themselves resolved through the container and
must produce a callable pair. A loadable factory class named by `setFactoryClass()` does not need a separate service
registration: the container constructs and caches it because that class was explicitly selected as the service's
factory. Implement reusable factory contracts with `Arp\Container\Factory\ServiceFactoryInterface`.

### Explicit ObjectFactory

`Arp\Container\Factory\ObjectFactory` constructs the class named by the requested service ID only when it is explicitly
selected as that service's construction policy:

```php
use Arp\Container\Factory\ObjectFactory;

$container = new Container();
$container->setFactory(stdClass::class, new ObjectFactory());

assert($container->has(stdClass::class));
$object = $container->get(stdClass::class);
```

The configuration-first equivalent is also supported:

```php
$container->setFactoryClass(HealthCheck::class, ObjectFactory::class);
```

Without one of those definitions, class existence alone does not make an ID available and `ObjectFactory` is never
selected automatically.

With `null` options, `ObjectFactory` calls the constructor with no arguments. With an options array, it passes that
entire array as one constructor argument; it does not unpack the array:

```php
$container->setFactory(ApiClient::class, new ObjectFactory());
$client = $container->build(ApiClient::class, [
    'endpoint' => 'https://example.test',
]); // equivalent to new ApiClient(['endpoint' => 'https://example.test'])
```

When `ObjectFactory` is invoked, unknown, non-instantiable, or constructor-failing classes raise
`ServiceFactoryException`. Constructor failures are available as the previous exception. An unknown ID with no
explicit factory definition raises `NotFoundException` before `ObjectFactory` is involved.

## Aliases

Alias targets may be stored services, factories, factory classes, or existing aliases.

```php
$container->setFactory(ApiClient::class, ApiClientFactory::class);
$container->setAlias('api-client', ApiClient::class);
$container->setAlias('default-client', 'api-client');

$client = $container->get('default-client');
```

Alias chains are followed by `has()`, `get()`, and `build()`. Circular alias configuration is rejected, and malformed
cycles injected through a custom registry fail with `CircularDependencyException` instead of recursing indefinitely.

For compatibility with existing mutation behavior, `setAlias()` may retain a loadable class name as its target before
that class has an explicit definition. The alias remains unavailable: `has($alias)` returns `false`, and `get($alias)`
and `build($alias)` raise `NotFoundException` without constructing the class. Explicitly registering the target later
makes the alias available.

Removing an alias does not remove its target. Removing a target leaves dependent aliases configured but unavailable:
`has($alias)` returns `false` and `get($alias)` raises `NotFoundException`. Re-registering the target makes those aliases
available again.

## Replacement and Removal

The container uses deterministic, last-explicit-definition-wins semantics for a service ID:

```php
$container->set('service', $first);
$container->setFactory('service', $replacementFactory); // replaces the stored value

$container->setAlias('service', 'target'); // replaces any value or factory named "service"
$container->set('service', $replacement);  // replaces that alias
```

An internally cached shared factory result does not discard the factory definition, so `build()` remains available.
Calling `set()` explicitly for that ID does discard the factory; a later `build()` then raises `NotFoundException` until
a factory is registered again.

`remove()` deletes the stored value, factory, factory-class definition, and alias for exactly one ID. Removing an
unknown ID is an idempotent no-op.

## Configuration Providers

`ConfigServiceProvider` registers `services`, then `factories`, then `aliases`:

```php
use Arp\Container\Container;
use Arp\Container\Factory\ObjectFactory;
use Arp\Container\Provider\ConfigServiceProvider;

$provider = new ConfigServiceProvider([
    'services' => [
        'config' => ['environment' => 'production'],
    ],
    'factories' => [
        ApiClient::class => ApiClientFactory::class,
        HealthCheck::class => ObjectFactory::class,
        Report::class => [ReportFactory::class, 'create'],
    ],
    'aliases' => [
        'api-client' => ApiClient::class,
    ],
]);

$container = new Container($provider);
```

Because registration uses that order and explicit definitions replace earlier definitions, a factory wins over a
same-ID value and an alias wins over a same-ID value or factory.

Each section must be an array and every service/alias identifier must be a string. Factory definitions may be callable,
a factory class string, a callable array, or `[factory-class-string, method-string]`. Invalid sections, identifiers,
factory tuples, and aliases raise `ServiceProviderException`; `Container::configure()` wraps provider failures in a
`ContainerException` and preserves the original exception.

`ServiceProviderInterface::registerServices()` receives `ContainerInterface`, allowing providers to depend on the
container contract rather than the final concrete class.

## PSR-11 and Exception Behaviour

- A missing requested ID raises `Arp\Container\Exception\NotFoundException`, which implements
  `Psr\Container\NotFoundExceptionInterface`.
- Container, runtime, invalid-argument, circular-dependency, and service-factory failures implement
  `Psr\Container\ContainerExceptionInterface` through the package exception hierarchy.
- A missing dependency encountered while constructing a known service is reported as a general `ContainerException`,
  not as though the requested service were missing.
- Existing non-not-found PSR container exceptions from factories propagate unchanged.
- Other factory and provider failures are wrapped with a safe outer message and retained as the previous exception.
- Circular factory dependencies are detected for both shared `get()` and non-shared `build()` resolution.
- Resolution state is always cleaned after success or failure, so a corrected dependency can be retried.
- `has()` returns `true` only for a stored service, registered factory, registered factory class, or alias whose final
  target has one of those explicit definitions. It is side-effect free and never constructs a service.
- `get()` raises `NotFoundException` for every unknown identifier, including a valid unregistered class name.
- `build()` requires an explicitly registered factory or factory-class recipe; it never infers one from a class name.

## Public API

Primary container API:

- `Arp\Container\ContainerInterface`
- `Arp\Container\Container`

Factory API:

- `Arp\Container\Factory\ServiceFactoryInterface`
- `Arp\Container\Factory\ObjectFactory`
- `Arp\Container\Factory\Exception\ServiceFactoryException`

Provider API:

- `Arp\Container\Provider\ServiceProviderInterface`
- `Arp\Container\Provider\ConfigServiceProvider`
- `Arp\Container\Provider\Exception\ServiceProviderException`

Registry API for advanced storage composition:

- `Arp\Container\Registry\RegistryInterface` and `Registry`
- `Arp\Container\Registry\ContainerRegistryInterface` and `ContainerRegistry`

Container exceptions:

- `ContainerException`
- `RuntimeException`
- `NotFoundException`
- `CircularDependencyException`
- `InvalidArgumentException`

Production classes are autoloaded from `Arp\Container\` through `src/`.

## Migration Notes for the Unreleased PHP 8.4 Baseline

- PHP 8.4 is now the minimum; Composer resolves dependencies against platform PHP 8.4.0.
- Class names are no longer implicitly constructible. `has(SomeClass::class)` is `false`, and `get()` or `build()`
  raises `NotFoundException`, until the class ID is explicitly registered. This intentional breaking change is
  intended for the next compatibility release; this repository work does not create that release or tag.
- Migrate previous implicit-class calls by registering a service factory with `setFactory()`, a configuration-friendly
  factory class with `setFactoryClass()`, or `ObjectFactory` explicitly for deliberately simple construction:

  ```php
  $container->setFactoryClass(ApiClient::class, ApiClientFactory::class);
  $container->setFactory(HealthCheck::class, new ObjectFactory());
  ```
- Registered and factory-returned `null` values are now valid shared services.
- Explicit service, factory, factory-class, and alias registrations for the same ID now replace one another. Review
  configuration that intentionally declared more than one definition kind for an ID.
- `ContainerInterface` adds `remove(string $id): self`.
- `ServiceProviderInterface::registerServices()` now accepts `ContainerInterface` rather than the concrete `Container`.
  Provider implementations using the concrete parameter must widen it.
- `ServiceFactoryInterface::__invoke()` now declares a `mixed` return type. Implementations must use a compatible return
  type.
- Malformed `ConfigServiceProvider` sections and definitions now raise `ServiceProviderException` instead of being
  ignored or leaking `TypeError`.
- Factory and provider wrapper messages no longer copy arbitrary underlying exception messages. Inspect `getPrevious()`
  when trusted diagnostic detail is needed.
- Alias chains are supported and cycles are rejected explicitly.

See [CHANGELOG.md](CHANGELOG.md) for the complete unreleased change summary. No release or tag is created by these
changes.

## Development

The repository-local wrappers run Composer and PHP in an extension-free PHP 8.4 CLI container. No application,
database, queue, or other external service is required.

```bash
bin/php -v
bin/composer install
bin/composer validate --strict
bin/composer check-platform-reqs
bin/composer test
bin/composer analyse
bin/composer cs-check
bin/composer audit --locked
bin/composer qa
```

`bin/qa` is a shortcut for `bin/composer qa`. The complete QA command runs strict Composer validation, platform checks,
PHPUnit, PHPStan level 9, PHP_CodeSniffer, PHP CS Fixer dry-run, Composer audit, and `git diff --check`.

Default QA commands do not modify source files. Apply intentional formatting fixes with:

```bash
bin/composer cs-fix
```

## License

This package is released under the MIT License. See [LICENSE.md](LICENSE.md).
