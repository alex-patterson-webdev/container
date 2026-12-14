# ARP Container

`alex-patterson-webdev/container` is a lightweight PSR-11 container for PHP 8.4 and newer, with explicit service
registration, first-class factories, configuration-friendly factory classes, aliases, and predictable shared or fresh
construction.
It works as a standalone component and as the service container for configuration-driven ARP applications.

Services are registered explicitly. A loadable class name is a useful service ID, but it is not automatically treated
as a service definition.

## Features

- Store any PHP value, including objects, scalars, arrays, callables, and `null`.
- Create lazy shared services with callable factories or reusable factory classes.
- Build fresh values from an explicitly registered factory recipe.
- Register service definitions from arrays with `ConfigServiceProvider`.
- Use aliases, alias chains, deterministic replacement, and idempotent removal.
- Detect circular factory and alias dependencies.
- Report missing and failed services through PSR-11 exception contracts.

## Requirements

- PHP 8.4 or newer
- `psr/container` 2.x

## Installation

```bash
composer require alex-patterson-webdev/container
```

## Quick Start

Create a container, store a value, and retrieve it by its string ID:

```php
<?php

use Arp\Container\Container;

$container = new Container();

$container->set('application.name', 'Example');

assert($container->has('application.name'));
assert('Example' === $container->get('application.name'));
```

`Container` implements `Arp\Container\ContainerInterface`, which extends `Psr\Container\ContainerInterface`.

## Service Values and Explicit IDs

`set()` accepts any PHP value. Presence is tracked independently of the value, so falsy values and `null` remain valid
services:

```php
<?php

$container->set('application.debug', false);
$container->set('application.metadata', ['environment' => 'production']);
$container->set('application.optional_value', null);
$container->set('application.retry_count', 0);

assert($container->has('application.optional_value'));
assert(null === $container->get('application.optional_value'));
```

Class and interface names make descriptive IDs when the service is registered explicitly:

```php
<?php

$logger = new Logger();

$container->set(LoggerInterface::class, $logger);

assert($container->has(LoggerInterface::class));
assert($logger === $container->get(LoggerInterface::class));
```

`class_exists(Logger::class)` alone does not make `Logger::class` available. Until an ID has a stored service, factory,
factory-class recipe, or available alias, `has()` returns `false` and `get()` raises `NotFoundException`.

## Callable Factories

Factories create services lazily. A concise factory may declare only the arguments it uses:

```php
<?php

use Arp\Container\ContainerInterface;

$container->setFactory(
    ClockInterface::class,
    static fn (ContainerInterface $container): ClockInterface => new SystemClock(),
);

$clock = $container->get(ClockInterface::class);
```

The container invokes every user-defined factory with three arguments, but PHP permits unused trailing arguments to be
omitted from the callable declaration. The complete signature is:

```php
<?php

use Arp\Container\ContainerInterface;

$container->setFactory(
    'http_client.default',
    static function (
        ContainerInterface $container,
        string $serviceName,
        ?array $options = null,
    ): HttpClient {
        $defaults = $container->get('http_client.defaults');
        if (!$defaults instanceof HttpClientOptions) {
            throw new RuntimeException('Invalid HTTP client defaults');
        }

        $baseUri = $options['base_uri'] ?? $defaults->baseUri;
        $timeout = $options['timeout'] ?? $defaults->timeout;

        return new HttpClient($baseUri, $timeout, $serviceName);
    },
);
```

Factories receive, in order:

1. the ARP `ContainerInterface`;
2. the resolved target service ID; and
3. a nullable options array.

Calling `get('http_client.default')` passes `null` options and caches the result. Calling
`build('http_client.default', $options)` passes that array and returns a fresh result.

## Factory Classes

Factory classes keep construction logic reusable and independently testable. Implementing `ServiceFactoryInterface`
documents the standard callable contract:

```php
<?php

use Arp\Container\ContainerInterface;
use Arp\Container\Factory\Exception\ServiceFactoryException;
use Arp\Container\Factory\ServiceFactoryInterface;

final readonly class HttpClient
{
    public function __construct(
        public string $baseUri,
        public int $timeout,
        public string $serviceName,
    ) {
    }
}

final class HttpClientFactory implements ServiceFactoryInterface
{
    public function __invoke(
        ContainerInterface $container,
        string $serviceName,
        ?array $options = null,
    ): HttpClient {
        $optionsByService = $container->get('http_client.options');
        if (!is_array($optionsByService)) {
            throw new ServiceFactoryException('HTTP client options must be an array');
        }

        $configuredOptions = $optionsByService[$serviceName] ?? null;
        if (!is_array($configuredOptions)) {
            throw new ServiceFactoryException(
                sprintf("No HTTP client options are configured for '%s'", $serviceName),
            );
        }

        $effectiveOptions = array_replace($configuredOptions, $options ?? []);
        $baseUri = $effectiveOptions['base_uri'] ?? null;
        $timeout = $effectiveOptions['timeout'] ?? null;

        if (!is_string($baseUri) || !is_int($timeout)) {
            throw new ServiceFactoryException(
                sprintf("Invalid HTTP client options for '%s'", $serviceName),
            );
        }

        return new HttpClient($baseUri, $timeout, $serviceName);
    }
}
```

Register the class directly as the construction recipe for a service:

```php
<?php

$container->setFactoryClass(
    'http_client.camera',
    HttpClientFactory::class,
);
```

The factory class does not need a separate service registration when it is loadable and can be constructed without
arguments. The container resolves and caches the factory object, then calls `__invoke()`. To use another public method,
pass its name as the third argument:

```php
<?php

$container->setFactoryClass(
    ReportService::class,
    ReportServiceFactory::class,
    'create',
);
```

The resolved factory class and selected method must form a callable pair. Registration is lazy, so invalid factory
classes or methods fail when the service is requested.

## Factory Options and Reuse

Factory options are supplied at build time; they are not stored by `setFactory()` or `setFactoryClass()`. Reusable
factory classes can obtain per-service defaults from another explicitly registered service and use the requested ID to
select the correct configuration:

```php
<?php

$container->set('http_client.options', [
    'http_client.camera' => [
        'base_uri' => 'http://camera.local',
        'timeout' => 10,
    ],
    'http_client.notifications' => [
        'base_uri' => 'https://notifications.example',
        'timeout' => 30,
    ],
]);

$container->setFactoryClass('http_client.camera', HttpClientFactory::class);
$container->setFactoryClass('http_client.notifications', HttpClientFactory::class);

$cameraClient = $container->get('http_client.camera');
$notificationClient = $container->get('http_client.notifications');

assert($cameraClient !== $notificationClient);
assert('http://camera.local' === $cameraClient->baseUri);
assert('https://notifications.example' === $notificationClient->baseUri);
```

Each service ID has its own shared result. Both IDs reuse `HttpClientFactory`, while the factory selects the appropriate
defaults by `$serviceName`.

`build()` passes temporary options to the same registered recipe. In the factory above, build-time values override the
configured defaults through `array_replace()`:

```php
<?php

$fastCameraClient = $container->build('http_client.camera', [
    'timeout' => 1,
]);

assert(1 === $fastCameraClient->timeout);
assert($fastCameraClient !== $cameraClient);
assert($cameraClient === $container->get('http_client.camera'));
```

The exact meaning and precedence of options belongs to the factory implementation. The container only passes the
nullable array unchanged.

## Configuration-Driven Registration

`ConfigServiceProvider` applies stored services, factories, and aliases in that order. This makes string factory-class
definitions convenient for application-owned configuration:

```php
<?php

use Arp\Container\Container;
use Arp\Container\ContainerInterface;
use Arp\Container\Provider\ConfigServiceProvider;

$provider = new ConfigServiceProvider([
    'services' => [
        'application.name' => 'Example',
        'http_client.options' => [
            'http_client.camera' => [
                'base_uri' => 'http://camera.local',
                'timeout' => 10,
            ],
        ],
    ],
    'factories' => [
        ClockInterface::class => static fn (ContainerInterface $container): ClockInterface => new SystemClock(),
        'http_client.camera' => HttpClientFactory::class,
        ReportService::class => [ReportServiceFactory::class, 'create'],
    ],
    'aliases' => [
        HttpClient::class => 'http_client.camera',
    ],
]);

$container = new Container();
$container->configure($provider);
```

`ConfigServiceProvider` implements `ServiceProviderInterface`, whose `registerServices()` method accepts
`ContainerInterface`. Code working only with that contract can apply the provider directly:

```php
<?php

/** @var ContainerInterface $container */
$provider->registerServices($container);
```

The supported configuration shapes are:

| Section | Shape | Registration performed |
| --- | --- | --- |
| `services` | `service-id => mixed` | `set()` |
| `factories` | `service-id => callable` | `setFactory()` |
| `factories` | `service-id => FactoryClass::class` | `setFactoryClass()` using `__invoke` |
| `factories` | `service-id => [FactoryClass::class, 'method']` | `setFactoryClass()` using that method |
| `aliases` | `alias-id => target-id` | `setAlias()` |

Factory configuration does not include a registration-time options field. Store reusable configuration in the
`services` section and/or pass temporary options to `build()`.

A provider can also be supplied to the constructor:

```php
<?php

$container = new Container($provider);
```

## Shared Services and Fresh Builds

Factory results resolved through `get()` are shared by service ID:

```php
<?php

$first = $container->get('http_client.camera');
$second = $container->get('http_client.camera');

assert($first === $second);

$fresh = $container->build('http_client.camera');

assert($fresh !== $first);
assert($first === $container->get('http_client.camera'));
```

`build()` requires an explicitly registered callable factory or factory-class recipe. A stored value alone cannot be
built, and a loadable class name is never selected automatically.

## Explicit ObjectFactory

`ObjectFactory` is an opt-in construction policy for simple classes:

```php
<?php

use Arp\Container\Factory\ObjectFactory;

$container->setFactory(HealthCheck::class, new ObjectFactory());

$shared = $container->get(HealthCheck::class);
$fresh = $container->build(HealthCheck::class);

assert($shared !== $fresh);
```

With `null` options, `ObjectFactory` calls the constructor without arguments. When `build()` supplies an array,
`ObjectFactory` passes that entire array as one constructor argument; it does not unpack the array.

## Availability, Aliases, and Mutation

`has()` reports explicit availability without invoking a factory or constructing a service:

```php
<?php

$container = new Container();

assert(class_exists(HttpClient::class));
assert(!$container->has(HttpClient::class));

$container->setFactoryClass('logger.application', LoggerFactory::class);
$container->setAlias(LoggerInterface::class, 'logger.application');

assert($container->has(LoggerInterface::class));
assert($container->get('logger.application') === $container->get(LoggerInterface::class));
```

Alias targets must already be explicit and available. Alias chains are supported, and aliases resolve to the final
target before the factory is called. Removing a target leaves dependent aliases configured but unavailable until that
target is registered again.

`set()`, `setFactory()`, `setFactoryClass()`, and `setAlias()` use last-definition-wins behavior for the same ID. Each
new explicit definition removes the previous value, factory, factory-class recipe, or alias for that ID.

```php
<?php

$container->remove('logger.application');

assert(!$container->has('logger.application'));
assert(!$container->has(LoggerInterface::class));
```

`remove()` is idempotent and removes every definition for exactly the supplied ID. Removing an alias does not remove
its target.

`has()` being `true` means a definition is available; it does not guarantee that a lazy factory will complete
successfully.

## PSR-11 and Error Handling

| Situation | Result |
| --- | --- |
| Unknown or unregistered ID | `Psr\Container\NotFoundExceptionInterface` |
| Known service whose factory fails | `Psr\Container\ContainerExceptionInterface` |
| Missing dependency inside a known factory | Outer container exception with the not-found cause preserved |
| Circular factory or alias dependency | `Arp\Container\Exception\CircularDependencyException` |

The package exception hierarchy implements the corresponding PSR-11 contracts. Unexpected factory and provider
failures receive safe outer messages, and the original exception remains available through `getPrevious()` for trusted
diagnostics. Existing non-not-found PSR container exceptions from factories propagate unchanged.

## Public API at a Glance

| Method | Purpose |
| --- | --- |
| `set(string $id, mixed $service)` | Store a shared value immediately |
| `setFactory(string $id, mixed $factory)` | Register a callable factory or factory-class string |
| `setFactoryClass(string $id, string $factoryClass, ?string $method = null)` | Register a lazy factory-class recipe |
| `has(string $id)` | Check explicit availability without construction |
| `get(string $id)` | Resolve a shared value or cached factory result |
| `build(string $id, ?array $arguments = null)` | Invoke a registered factory recipe for a fresh value |
| `setAlias(string $alias, string $id)` | Point an alias at an available definition |
| `remove(string $id)` | Remove all definitions for one ID |
| `configure(ServiceProviderInterface $provider)` | Apply provider-owned registrations |

Advanced consumers can supply custom `RegistryInterface` implementations through `ContainerRegistryInterface`.

## Development and QA

The repository-local wrappers run the package in a PHP 8.4 CLI container. No external services are required.

```bash
bin/php -v
bin/composer install
bin/composer test
bin/composer analyse
bin/composer cs-check
bin/composer audit --locked
bin/composer qa
```

`bin/composer qa` runs strict Composer validation, platform checks, PHPUnit, PHPStan level 9, PHP_CodeSniffer, PHP CS
Fixer dry-run, Composer audit, and `git diff --check`. Apply intentional formatting fixes with `bin/composer cs-fix`.

The same QA command runs in CI. The wrappers build their image from `php:8.4-cli`; run `docker pull php:8.4-cli` to use
the latest PHP 8.4 release.

Please report security problems privately, as described in the
[security policy](https://github.com/alex-patterson-webdev/container/blob/master/SECURITY.md).

## Compatibility and Migration

PHP 8.4 is the minimum supported version. Consumers upgrading from the former implicit-class behavior must explicitly
register class IDs with `set()`, `setFactory()`, `setFactoryClass()`, or an equivalent provider definition. Explicit
`ObjectFactory` registration is available for deliberately simple construction.

See [CHANGELOG.md](CHANGELOG.md) for the complete compatibility and migration notes.

## License

This package is released under the MIT License. See [LICENSE.md](LICENSE.md).
