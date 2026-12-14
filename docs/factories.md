---
title: Factories
nav_order: 4
---

# Factories

A factory is code that creates a service. The container runs it when the service is first needed.

The examples on this page create this class:

```php
final readonly class HttpClient
{
    public function __construct(
        public string $baseUri,
        public int $timeout = 30,
    ) {
    }
}
```

## Use a closure

```php
use Arp\Container\Container;
use Arp\Container\ContainerInterface;

$container = new Container();
$container->set('api.uri', 'https://api.example.com');

$container->setFactory(
    HttpClient::class,
    static fn (ContainerInterface $container): HttpClient => new HttpClient($container->get('api.uri')),
);

assert('https://api.example.com' === $container->get(HttpClient::class)->baseUri);
```

Every factory is called with three arguments. A closure can leave out the ones it does not need:

| Argument | Type | Contents |
| --- | --- | --- |
| `$container` | `ContainerInterface` | The container, for fetching other services |
| `$name` | `string` | The ID of the service being created |
| `$options` | `array` or `null` | The options given to `build()`, or `null` |

Any callable works, apart from a string. A string is always read as the name of a [factory class](#use-a-factory-class).
To use a named function, write it as `my_function(...)`.

## Use a factory class

A class keeps longer code out of your configuration and is easier to test. Implement `ServiceFactoryInterface`:

```php
use Arp\Container\Factory\ServiceFactoryInterface;

final class HttpClientFactory implements ServiceFactoryInterface
{
    public function __invoke(ContainerInterface $container, string $name, ?array $options = null): HttpClient
    {
        $config = array_replace($container->get('http.clients')[$name], $options ?? []);

        return new HttpClient($config['uri'], $config['timeout']);
    }
}
```

Because the factory receives the service ID, one class can create several services:

```php
$container->set('http.clients', [
    'http.orders' => ['uri' => 'https://orders.example.com', 'timeout' => 10],
    'http.search' => ['uri' => 'https://search.example.com', 'timeout' => 2],
]);

$container->setFactoryClass('http.orders', HttpClientFactory::class);
$container->setFactoryClass('http.search', HttpClientFactory::class);

assert(10 === $container->get('http.orders')->timeout);
assert(2 === $container->get('http.search')->timeout);
```

The class name is checked when the service is created, not when you register it.

### Test a factory

A factory class is an ordinary object, so a test can create it and call it. Give it a container with only the services it
needs:

```php
$testContainer = new Container();
$testContainer->set('http.clients', [
    'http.test' => ['uri' => 'https://test.example.com', 'timeout' => 5],
]);

$factory = new HttpClientFactory();
$client = $factory($testContainer, 'http.test');

assert('https://test.example.com' === $client->baseUri);
assert(5 === $client->timeout);
```

In PHPUnit, use `assertSame()` in place of `assert()`.

### Use another method

The interface is optional. Give a method name to call that method instead of `__invoke()`:

```php
final class ClientBuilder
{
    public function create(): HttpClient
    {
        return new HttpClient('https://builder.example.com');
    }
}

$container->setFactoryClass('http.builder', ClientBuilder::class, 'create');

assert('https://builder.example.com' === $container->get('http.builder')->baseUri);
```

### Give a factory its own dependencies

If the factory class is not registered, the container creates it without constructor arguments. It then keeps the
factory as a service, so that it is created only once:

```php
assert($container->has(HttpClientFactory::class));
```

If the factory needs constructor arguments, register it like any other service:

```php
final readonly class RegionalClientFactory
{
    public function __construct(private string $region)
    {
    }

    public function __invoke(): HttpClient
    {
        return new HttpClient(sprintf('https://%s.example.com', $this->region));
    }
}

$container->setFactory(
    RegionalClientFactory::class,
    static fn (): RegionalClientFactory => new RegionalClientFactory('eu'),
);
$container->setFactoryClass('http.regional', RegionalClientFactory::class);

assert('https://eu.example.com' === $container->get('http.regional')->baseUri);
```

## Pass options

`build()` creates a new service and can pass options to the factory. What they mean is up to the factory.
`HttpClientFactory` uses them to override the stored settings:

```php
$client = $container->build('http.orders', ['timeout' => 1]);

assert(1 === $client->timeout);
assert('https://orders.example.com' === $client->baseUri);
```

See [Shared and fresh services](shared-and-fresh-services.md) for the difference between `build()` and `get()`.

## Create simple classes

`ObjectFactory` creates the class named by the service ID. Use it for classes that need no constructor arguments:

```php
use Arp\Container\Factory\ObjectFactory;

final class Cart
{
    public function __construct(public readonly array $options = [])
    {
    }
}

$container->setFactory(Cart::class, new ObjectFactory());

assert([] === $container->get(Cart::class)->options);
```

Options from `build()` are passed as one array, in the first constructor argument. They are not spread over several
arguments:

```php
$cart = $container->build(Cart::class, ['currency' => 'GBP']);

assert(['currency' => 'GBP'] === $cart->options);
```
