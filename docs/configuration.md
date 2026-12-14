---
title: Configuration and providers
nav_order: 7
---

# Configuration and providers

A provider registers a group of services. Use one to keep registration out of your bootstrap code.

## Use an array

`ConfigServiceProvider` reads an array, which can come from a configuration file:

```php
use Arp\Container\Container;
use Arp\Container\Provider\ConfigServiceProvider;

final readonly class Mailer
{
    public function __construct(public string $sender)
    {
    }
}

final class MailerFactory
{
    public function __invoke(Container $container): Mailer
    {
        return new Mailer($container->get('mail.sender'));
    }

    public function createForSupport(): Mailer
    {
        return new Mailer('support@example.com');
    }
}

$container = new Container(new ConfigServiceProvider([
    'services' => [
        'mail.sender' => 'hello@example.com',
    ],
    'factories' => [
        Mailer::class => MailerFactory::class,
        'mailer.support' => [MailerFactory::class, 'createForSupport'],
        'mailer.billing' => static fn (): Mailer => new Mailer('billing@example.com'),
    ],
    'aliases' => [
        'mailer' => Mailer::class,
    ],
]));

assert('hello@example.com' === $container->get('mailer')->sender);
assert('support@example.com' === $container->get('mailer.support')->sender);
assert('billing@example.com' === $container->get('mailer.billing')->sender);
```

Every section is optional:

| Section | Entry | Same as |
| --- | --- | --- |
| `services` | `'id' => $value` | `set()` |
| `factories` | `'id' => $callable` | `setFactory()` |
| `factories` | `'id' => FactoryClass::class` | `setFactoryClass()` |
| `factories` | `'id' => [FactoryClass::class, 'method']` | `setFactoryClass()` with a method |
| `aliases` | `'alias' => 'id'` | `setAlias()` |

The sections are read in that order, so an alias can refer to anything in `services` or `factories`.

### Order of aliases

Aliases are registered from top to bottom. If an alias points to another alias, list the target first:

```php
$container = new Container(new ConfigServiceProvider([
    'services' => ['mailer.main' => new Mailer('hello@example.com')],
    'aliases' => [
        'mailer.default' => 'mailer.main',
        'mailer' => 'mailer.default',
    ],
]));

assert($container->has('mailer'));
```

With those two lines the other way round, the container throws an exception because `mailer.default` does not exist yet.

## Write a provider

Implement `ServiceProviderInterface` when an array is not enough, for example to register services under a condition:

```php
use Arp\Container\ContainerInterface;
use Arp\Container\Provider\ServiceProviderInterface;

final readonly class MailProvider implements ServiceProviderInterface
{
    public function __construct(private bool $debug)
    {
    }

    public function registerServices(ContainerInterface $container): void
    {
        $container->set('mail.sender', $this->debug ? 'test@example.com' : 'hello@example.com');
        $container->setFactoryClass(Mailer::class, MailerFactory::class);
    }
}
```

Apply it with `configure()`, which you can call as many times as you need:

```php
$container = new Container();
$container->configure(new MailProvider(debug: true));

assert('test@example.com' === $container->get(Mailer::class)->sender);
```

When two providers register the same ID, the last one wins. This lets an application replace the defaults of a library:

```php
$container->configure(new ConfigServiceProvider([
    'services' => [Mailer::class => new Mailer('override@example.com')],
]));

assert('override@example.com' === $container->get(Mailer::class)->sender);
```

A provider that fails part way through leaves the services it had already registered. See
[Error handling](error-handling.md#a-provider-fails) for the exception it causes.
