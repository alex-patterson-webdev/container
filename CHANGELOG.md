# Changelog

All notable changes to this project will be documented in this file.

## [1.1.0] - 2026-12-29

### Added

- Add `ServiceDefinitionValidator`, which finds all mistakes in the configuration of a `ConfigServiceProvider` without
  registering or creating a service. Its findings contain no ID or value, so they are safe to log.
- Add `StrictConfigServiceProvider`, which registers a configuration only when the validator finds no mistakes.
  `ConfigServiceProvider` does not change.

## [1.0.2] - 2026-12-14

### Added

- Add a GitHub Actions workflow that runs the QA suite on PHP 8.4 and 8.5.
- Add a security policy.
- Add a documentation site in `docs/`, and a test that runs every PHP example in it and in the README.

### Changed

- Exclude development files, including tests and tool configuration, from the installed Composer package.
- Select development tools for PHP 8.4.1, the first stable PHP 8.4 release. The package still supports `>=8.4`.

### Fixed

- Correct README examples that did not work as written. Detailed documentation moves from the README to `docs/`.
- Preserve exceptions that have a non-integer code, such as `PDOException` with an SQLSTATE, when a factory, constructor
  or provider fails. The container previously threw a `TypeError`. The wrapping exception now has the code `0`, and the
  original exception is available through `getPrevious()`.
- Use the runner tags that the GitLab CI job needs to run.

### Security

- Update the locked development tools, including PHP_CodeSniffer 3.13.6 (CVE-2026-67434) and Symfony Filesystem 8.2.1
  (CVE-2026-135803). Runtime dependencies are unchanged.

## [1.0.1] - 2026-07-29

### Added

- Add a PHP 8.4 GitLab CI job that installs locked dependencies and runs the package QA suite.

### Removed

- Remove the unused Scrutinizer configuration.
- Remove the unsupported Xdebug coverage Composer script from the package tooling.

## [1.0.0] - 2026-07-14

### Added

- Add repository-local PHP 8.4 CLI Docker tooling and `bin/php`, `bin/composer`, and `bin/qa` wrappers.
- Add strict Composer QA scripts, PHPUnit bootstrap/configuration, PHPStan level 9 with Mockery integration, PHP CS
  Fixer, and PHP_CodeSniffer checks.
- Add comprehensive tests for stored values, factories, object construction, build options, aliases, mutation,
  exceptions, providers, registries, and resolution cleanup.
- Add chained aliases and deterministic circular-alias detection.
- Add `ContainerInterface::remove()` for idempotent removal of all definitions for an ID.
- Add complete standalone component-library usage, API, development, and migration documentation.

### Changed

- Require PHP 8.4 or newer and set Composer's platform PHP to 8.4.0.
- Update the locked development dependency set, including PHPUnit 10.5.64, PHPStan 2.2.5, PHP CS Fixer 3.95.13,
  PHPStan Mockery 2.0.0, and PHP_CodeSniffer 3.13.5.
- Keep `psr/container` 2.0.2 as the only direct runtime package dependency.
- Remove the unnecessary development minimum-stability settings and private Composer repository declaration.
- Require service IDs to have an explicit stored value, factory, factory-class definition, or alias to an explicit
  target; loadable class names are no longer inferred as services.
- Keep `ObjectFactory` as an explicitly selected construction policy through `setFactory()`, `setFactoryClass()`, and
  configuration-driven factory definitions.
- Require alias targets to be explicitly available when configured; class existence alone no longer permits alias
  registration.
- Use last-explicit-definition-wins behaviour across stored values, factories, factory classes, and aliases.
- Change `ServiceProviderInterface::registerServices()` to accept `ContainerInterface` rather than final `Container`.
- Declare `mixed` as the `ServiceFactoryInterface::__invoke()` return type and document factory option shapes.
- Validate `ConfigServiceProvider` sections, string identifiers, callable factories, and factory method tuples.
- Use safe outer messages for wrapped factory and provider failures while preserving the previous exception.

### Fixed

- Preserve registered `null` values and cache `null` factory results as valid services.
- Always clear active resolution state after factory success, failure, missing dependencies, or circular dependencies.
- Detect circular dependencies through `build()` and indirect factory-class resolution.
- Report a missing factory dependency as construction failure for the requested service rather than as requested-service
  absence.
- Correct reversed service and factory-class names in missing factory-class errors.
- Prevent alias recursion, follow aliases in `has()`, and report removed alias targets as unavailable.
- Ensure replacing a cached factory definition invalidates the cached result while retaining factories behind internal
  shared caches for later `build()` calls.
- Reject non-instantiable object-factory targets and wrap constructor failures as `ServiceFactoryException` with the
  original cause.
- Normalize all service-provider failures to `ContainerException` with preserved causes.
- Remove the default test suite's dependency on a coverage driver and update deprecated PHPUnit data providers.

### Security

- Update PHPUnit beyond the version affected by CVE-2026-24765.
- Stop copying arbitrary underlying factory and provider exception messages into public wrapper messages.

### Migration

- Consumers must run PHP 8.4 or newer.
- Providers implementing this package's `ServiceProviderInterface` must accept `ContainerInterface`.
- Factory implementations must declare a return type compatible with `mixed`.
- Consumers relying on implicit FQCN construction must register the class ID explicitly. `has(FQCN)` now returns
  `false`, and `get(FQCN)` or `build(FQCN)` raises `NotFoundException`, when the ID has no definition.
- Use `setFactory(FQCN, $factory)` or `setFactoryClass(FQCN, FactoryClass::class)` for application-owned construction.
  For deliberately simple reflection construction, explicitly use
  `setFactory(FQCN, new Arp\Container\Factory\ObjectFactory())` or configure `ObjectFactory::class` as the factory class.
- Consumers declaring conflicting service/factory/alias definitions for one ID must account for deterministic
  last-definition-wins replacement.
- Invalid provider configuration that was previously ignored or leaked a `TypeError` now raises
  `ServiceProviderException`.
- Diagnostic code that relied on wrapped exception message text should inspect the preserved previous exception in a
  trusted context.
