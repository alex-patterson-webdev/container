# Container Component Library Guidance

## Repository Role

- This repository is a standalone PSR-11 dependency injection container component library.
- Keep runtime code framework-agnostic and independently usable by ARP and non-ARP consumers.
- Do not add application modules, application bootstrapping, Doctrine or Messenger integration, database services, queue
  services, or application-specific service definitions.

## Working Style

- Preserve the public API unless an implementation prompt explicitly approves a change.
- Add characterization or regression tests before changing container resolution behaviour.
- Keep implementation slices small and reviewable.
- Prefer existing package patterns over new abstractions.
- Avoid broad formatting churn and unrelated cleanup.

## Container Contracts

- `get()` returns shared registered values and caches factory results.
- `build()` invokes the applicable factory without replacing a shared service.
- Factories receive the container, resolved service name, and nullable options array.
- Container and not-found failures must retain their PSR-11 exception semantics.
- Keep aliases and circular dependency handling deterministic and safe.

## Validation

- Use the Docker-backed wrappers: `bin/php`, `bin/composer`, and `bin/qa`.
- Default QA commands must be non-mutating: `bin/composer test`, `bin/composer analyse`, `bin/composer cs-check`, and
  `bin/composer qa`.
- Use `bin/composer cs-fix` only when formatting changes are intended.
- Run PHPUnit, PHPStan, coding-standard checks, Composer validation/platform checks, and Composer audit before finishing.

## Documentation

- Document public concepts and intentional behaviour when they change.
- Keep the README short. Detailed documentation belongs in `docs/`, with one page per topic.
- Keep examples generic and focused on standalone component-library usage. Read each page as one PHP file: the test suite
  runs all of its PHP examples from top to bottom.
