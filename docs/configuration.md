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

## Check a configuration

`ConfigServiceProvider` stops at the first problem, and ignores some mistakes, such as a misspelled section name.
`ServiceDefinitionValidator` finds all of them, without registering or creating a service. Use it in a test or a build
step, or before you apply a configuration:

```php
use Arp\Container\Provider\ServiceDefinitionValidator;

$config = [
    'factorys' => [],
    'factories' => [
        Mailer::class => MailerFactory::class,
        'mailer.support' => [MailerFactory::class, 'createForSupport', 'extra'],
    ],
    'aliases' => ['mailer' => 'mailer.main'],
];

$validator = new ServiceDefinitionValidator();
$violations = $validator->validateDefinitions($config);

assert(2 === count($violations));
assert('Section 1 is unknown; use "services", "factories" or "aliases"' === $violations[0]->message);
assert('invalid_factory' === $violations[1]->code);
assert('Entry 2 of "factories" must be a class name, a callable or [class, method]' === $violations[1]->message);
```

There are two checks:

| Method | Checks |
| --- | --- |
| `validateDefinitions()` | Each definition on its own: section names, IDs, alias targets and factories |
| `validateAliases()` | The aliases against all definitions. Use it when the first check has no findings |

```php
unset($config['factorys'], $config['factories']['mailer.support']);

assert([] === $validator->validateDefinitions($config));

$violations = $validator->validateAliases($config);

assert('Entry 1 of "aliases" points to an unknown service' === $violations[0]->message);
```

An alias can also point to a service that the container already has. Pass a function that answers whether an ID is
registered:

```php
$container = new Container();
$container->set('mailer.main', new Mailer('hello@example.com'));

assert([] === $validator->validateAliases($config, $container->has(...)));
```

### Findings

A finding gives a `code`, the `section`, the `position` in that section and a `message`. It never contains an ID, a
target or a definition, because these can hold private text, so it is safe to log. Positions start at 1. Use one to look
up the ID in your own configuration:

```php
$violation = $validator->validateAliases($config)[0];

assert('mailer' === array_keys($config[$violation->section])[$violation->position - 1]);
```

`section` is `null` for an unknown section, and `position` is `null` when a whole section is invalid.

| Code | Meaning |
| --- | --- |
| `unknown_section` | The section is not `services`, `factories` or `aliases` |
| `invalid_section` | The section is not an array |
| `invalid_id` | The ID is blank, or a whole number such as `'123'`, which PHP turns into an integer |
| `invalid_factory` | The factory is not a class name, a callable, `[class]` or `[class, method]` |
| `invalid_alias_target` | The target is blank or not a string |
| `self_alias` | The alias points to itself |
| `unknown_alias_target` | The target does not exist |
| `late_alias_target` | The target is an alias that is listed later. See [Order of aliases](#order-of-aliases) |
| `circular_alias` | The alias is part of a circle. Every alias in the circle is reported |

`ServiceDefinitionViolation` has a constant for each code.

### Stricter than the provider

These factories are reported, although `ConfigServiceProvider` accepts them:

- a blank class name or method
- an extra or misspelled item, such as `[MailerFactory::class, 'metod' => 'create']`, which the provider ignores
- `null` as the method. Leave it out to use `__invoke()`
- a method of another class, such as `[MailerFactory::class, 'parent::create']`, which PHP has deprecated
- the class and the method in the wrong order

### What is not checked

- Whether a factory class exists. No class is loaded.
- A circle that runs through an alias the container already has. The container refuses it during registration.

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
