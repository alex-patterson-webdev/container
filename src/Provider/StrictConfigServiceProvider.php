<?php

declare(strict_types=1);

namespace Arp\Container\Provider;

use Arp\Container\ContainerInterface;
use Arp\Container\Provider\Exception\ServiceProviderException;

/**
 * Registers the same configuration as the ConfigServiceProvider, but only when it has no mistakes.
 */
final class StrictConfigServiceProvider implements ServiceProviderInterface
{
    /**
     * Stack traces contain this provider, and print_r() shows private properties. PHP never prints this type's value.
     */
    private readonly \SensitiveParameterValue $config;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(#[\SensitiveParameter] array $config)
    {
        $this->config = new \SensitiveParameterValue($config);
    }

    /**
     * @throws ServiceProviderException When the configuration has mistakes. The container is then unchanged
     */
    public function registerServices(#[\SensitiveParameter] ContainerInterface $container): void
    {
        /** @var array<string, mixed> $config */
        $config = $this->config->getValue();
        $validator = new ServiceDefinitionValidator();
        $violations = $validator->validateDefinitions($config)
            ?: $validator->validateAliases($config, $container->has(...));

        if ([] !== $violations) {
            throw new ServiceProviderException(
                'The configuration is not valid. ' . implode('. ', array_column($violations, 'message')),
            );
        }

        (new ConfigServiceProvider($config))->registerServices($container);
    }
}
