---
title: Getting started
nav_order: 2
---

# Getting started

## Requirements

- PHP 8.4 or newer
- [Composer](https://getcomposer.org/)

The only other package it installs is `psr/container`.

## Installation

```bash
composer require alex-patterson-webdev/container
```

## Your first service

Suppose an application has a `Mailer` that needs to know the sender's address:

```php
final readonly class Mailer
{
    public function __construct(public string $sender)
    {
    }
}
```

Store the address as a value, and register a factory that creates the mailer:

```php
use Arp\Container\Container;
use Arp\Container\ContainerInterface;

require_once 'vendor/autoload.php';

$container = new Container();

$container->set('mail.sender', 'hello@example.com');

$container->setFactory(
    Mailer::class,
    static fn (ContainerInterface $container): Mailer => new Mailer($container->get('mail.sender')),
);
```

Nothing has been created yet. The factory runs when you ask for the service:

```php
$mailer = $container->get(Mailer::class);

assert('hello@example.com' === $mailer->sender);
```

The container keeps the result, so the next call returns the same object:

```php
assert($mailer === $container->get(Mailer::class));
```

## Next steps

- [Factories](factories.md) explains how to move this code into a factory class.
- [Configuration and providers](configuration.md) explains how to register many services at once.
