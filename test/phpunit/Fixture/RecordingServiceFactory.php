<?php

declare(strict_types=1);

namespace ArpTest\Container\Fixture;

use Arp\Container\ContainerInterface;
use Arp\Container\Factory\ServiceFactoryInterface;

final class RecordingServiceFactory implements ServiceFactoryInterface
{
    public static int $instances = 0;

    /**
     * @var list<array{ContainerInterface, string, array<array-key, mixed>|null}>
     */
    public static array $invocations = [];

    public function __construct()
    {
        ++self::$instances;
    }

    /**
     * @param array<array-key, mixed>|null $options
     */
    public function __invoke(ContainerInterface $container, string $name, ?array $options = null): ExplicitService
    {
        return $this->create($container, $name, $options);
    }

    /**
     * @param array<array-key, mixed>|null $options
     */
    public function create(ContainerInterface $container, string $name, ?array $options = null): ExplicitService
    {
        self::$invocations[] = [$container, $name, $options];

        return new ExplicitService($options);
    }

    public static function reset(): void
    {
        self::$instances = 0;
        self::$invocations = [];
    }
}
