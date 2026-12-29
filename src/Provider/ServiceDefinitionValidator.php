<?php

declare(strict_types=1);

namespace Arp\Container\Provider;

/**
 * Finds the mistakes in the configuration of a ConfigServiceProvider, without registering or creating a service.
 *
 * A finding never contains an ID, an alias target or a definition, because these can hold private text.
 */
final class ServiceDefinitionValidator
{
    private const SECTIONS = [
        ConfigServiceProvider::SERVICES,
        ConfigServiceProvider::FACTORIES,
        ConfigServiceProvider::ALIASES,
    ];

    /**
     * Checks each definition on its own. No class is loaded, so a factory class that does not exist is not reported.
     *
     * @param array<array-key, mixed> $config
     *
     * @return list<ServiceDefinitionViolation>
     */
    public function validateDefinitions(#[\SensitiveParameter] array $config): array
    {
        $violations = [];
        $sectionPosition = 0;

        foreach ($config as $section => $definitions) {
            $sectionPosition++;

            if (!in_array($section, self::SECTIONS, true)) {
                $violations[] = new ServiceDefinitionViolation(
                    ServiceDefinitionViolation::UNKNOWN_SECTION,
                    null,
                    $sectionPosition,
                    sprintf('Section %d is unknown; use "services", "factories" or "aliases"', $sectionPosition),
                );
                continue;
            }

            if (!is_array($definitions)) {
                $violations[] = new ServiceDefinitionViolation(
                    ServiceDefinitionViolation::INVALID_SECTION,
                    $section,
                    null,
                    sprintf('Section "%s" must be an array', $section),
                );
                continue;
            }

            $position = 0;
            foreach ($definitions as $id => $definition) {
                $position++;

                if ($this->isBlank($id)) {
                    $violations[] = $this->violation(ServiceDefinitionViolation::INVALID_ID, $section, $position);
                }

                $code = match ($section) {
                    ConfigServiceProvider::FACTORIES => $this->checkFactory($definition),
                    ConfigServiceProvider::ALIASES => $this->checkAlias($id, $definition),
                    default => null,
                };

                if (null !== $code) {
                    $violations[] = $this->violation($code, $section, $position);
                }
            }
        }

        return $violations;
    }

    /**
     * Checks the aliases against all definitions. Use it when validateDefinitions() has no findings.
     *
     * @param array<array-key, mixed>       $config
     * @param (callable(string): bool)|null $isRegistered Tells whether an ID is already registered elsewhere, for
     *                                                    example in the container that receives the definitions
     *
     * @return list<ServiceDefinitionViolation>
     */
    public function validateAliases(
        #[\SensitiveParameter] array $config,
        #[\SensitiveParameter] ?callable $isRegistered = null,
    ): array {
        $aliases = $this->section($config, ConfigServiceProvider::ALIASES);
        $available = $this->section($config, ConfigServiceProvider::SERVICES)
            + $this->section($config, ConfigServiceProvider::FACTORIES);
        $circular = $this->circularAliases($aliases);
        $violations = [];
        $position = 0;

        foreach ($aliases as $alias => $target) {
            $position++;

            if (!is_string($target)) {
                continue;
            }

            $code = match (true) {
                isset($circular[$alias]) => ServiceDefinitionViolation::CIRCULAR_ALIAS,
                array_key_exists($target, $available),
                null !== $isRegistered && $isRegistered($target) => null,
                array_key_exists($target, $aliases) => ServiceDefinitionViolation::LATE_ALIAS_TARGET,
                default => ServiceDefinitionViolation::UNKNOWN_ALIAS_TARGET,
            };

            if (null !== $code) {
                $violations[] = $this->violation($code, ConfigServiceProvider::ALIASES, $position);
            }

            $available[$alias] = true;
        }

        return $violations;
    }

    private function checkFactory(#[\SensitiveParameter] mixed $factory): ?string
    {
        $valid = match (true) {
            is_string($factory) => !$this->isBlank($factory),
            is_array($factory) => $this->isArrayFactory($factory),
            default => is_callable($factory),
        };

        return $valid ? null : ServiceDefinitionViolation::INVALID_FACTORY;
    }

    /**
     * @param array<array-key, mixed> $factory
     */
    private function isArrayFactory(#[\SensitiveParameter] array $factory): bool
    {
        if (!array_is_list($factory) || [] === $factory || count($factory) > 2) {
            return false;
        }

        $method = $factory[1] ?? null;

        if (2 === count($factory) && ($this->isBlank($method) || str_contains($method, '::'))) {
            return false;
        }

        // is_callable() would load the class of [class, method], so only an object is checked further.
        return is_object($factory[0]) ? is_callable($factory) : !$this->isBlank($factory[0]);
    }

    private function checkAlias(#[\SensitiveParameter] mixed $alias, #[\SensitiveParameter] mixed $target): ?string
    {
        return match (true) {
            $this->isBlank($target) => ServiceDefinitionViolation::INVALID_ALIAS_TARGET,
            $alias === $target => ServiceDefinitionViolation::SELF_ALIAS,
            default => null,
        };
    }

    /**
     * @param array<array-key, mixed> $aliases
     *
     * @return array<array-key, mixed> The aliases that are part of a circle, by their ID
     */
    private function circularAliases(#[\SensitiveParameter] array $aliases): array
    {
        $circular = [];
        $visited = [];

        foreach (array_keys($aliases) as $id) {
            $path = [];

            while (is_string($aliases[$id] ?? null) && !isset($visited[$id])) {
                $visited[$id] = true;
                $path[$id] = count($path);
                $id = $aliases[$id];
            }

            if (isset($path[$id])) {
                $circular += array_slice($path, $path[$id], null, true);
            }
        }

        return $circular;
    }

    /**
     * @param array<array-key, mixed> $config
     *
     * @return array<array-key, mixed>
     */
    private function section(#[\SensitiveParameter] array $config, string $section): array
    {
        $definitions = $config[$section] ?? [];

        return is_array($definitions) ? $definitions : [];
    }

    /**
     * @phpstan-assert-if-false non-empty-string $value
     */
    private function isBlank(#[\SensitiveParameter] mixed $value): bool
    {
        return !is_string($value) || '' === trim($value);
    }

    private function violation(string $code, string $section, int $position): ServiceDefinitionViolation
    {
        $problem = match ($code) {
            ServiceDefinitionViolation::INVALID_ID => 'needs a non-blank string as its ID',
            ServiceDefinitionViolation::INVALID_FACTORY => 'must be a class name, a callable or [class, method]',
            ServiceDefinitionViolation::INVALID_ALIAS_TARGET => 'needs a non-blank string as its target',
            ServiceDefinitionViolation::SELF_ALIAS => 'points to itself',
            ServiceDefinitionViolation::UNKNOWN_ALIAS_TARGET => 'points to an unknown service',
            ServiceDefinitionViolation::LATE_ALIAS_TARGET => 'points to an alias that is listed after it',
            default => 'is part of a circle of aliases',
        };

        return new ServiceDefinitionViolation(
            $code,
            $section,
            $position,
            sprintf('Entry %d of "%s" %s', $position, $section, $problem),
        );
    }
}
