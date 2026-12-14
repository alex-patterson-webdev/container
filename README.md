# ARP Container

[![QA](https://github.com/alex-patterson-webdev/container/actions/workflows/qa.yml/badge.svg)](https://github.com/alex-patterson-webdev/container/actions/workflows/qa.yml)
[![Latest version](https://img.shields.io/packagist/v/alex-patterson-webdev/container)](https://packagist.org/packages/alex-patterson-webdev/container)

A lightweight [PSR-11](https://www.php-fig.org/psr/psr-11/) dependency injection container for PHP 8.4 and newer.

It is explicit by design. Services are created by factories: plain PHP that is easy to read, test and debug, in projects
of any size. There is no magic, so you can always see how a service is made.

**[Read the documentation](https://alex-patterson-webdev.github.io/container/)**

## Installation

```bash
composer require alex-patterson-webdev/container
```

## Example

```php
use Arp\Container\Container;
use Arp\Container\ContainerInterface;

final readonly class Mailer
{
    public function __construct(public string $sender)
    {
    }
}

$container = new Container();

$container->set('mail.sender', 'hello@example.com');

$container->setFactory(
    Mailer::class,
    static fn (ContainerInterface $container): Mailer => new Mailer($container->get('mail.sender')),
);

$mailer = $container->get(Mailer::class);

assert('hello@example.com' === $mailer->sender);
assert($mailer === $container->get(Mailer::class));
```

## Features

- [Store any value](https://alex-patterson-webdev.github.io/container/services.html), including `null`.
- [Create services when they are needed](https://alex-patterson-webdev.github.io/container/factories.html), with
  closures or reusable factory classes.
- [Share a service or create a fresh one](https://alex-patterson-webdev.github.io/container/shared-and-fresh-services.html).
- [Give a service another name](https://alex-patterson-webdev.github.io/container/aliases.html) with aliases.
- [Register services from an array](https://alex-patterson-webdev.github.io/container/configuration.html) or your own
  provider.
- [Find the cause of a failure](https://alex-patterson-webdev.github.io/container/error-handling.html) through standard
  PSR-11 exceptions. Services that depend on each other in a circle are detected.

## Upgrading

If you use version `0.1`, read the [upgrade guide](https://alex-patterson-webdev.github.io/container/upgrading.html).
The [changelog](CHANGELOG.md) lists every change.

## Development

You need Docker. The scripts in `bin/` run PHP 8.4 in a container:

```bash
bin/composer install
bin/qa
```

`bin/qa` runs the tests, PHPStan, the coding standards checks and a security audit. The tests also run every PHP example
in this file and in `docs/`. Use `bin/composer cs-fix` to correct formatting, and `docker pull php:8.4-cli` to get the
latest PHP 8.4 release.

Please report security problems privately, as described in the
[security policy](https://github.com/alex-patterson-webdev/container/blob/master/SECURITY.md).

## License

This package is released under the [MIT License](LICENSE.md).
