<?php

declare(strict_types=1);

namespace Arp\Container\Registry;

use Traversable;

final class Registry implements RegistryInterface
{
    /**
     * @var array<string, mixed>
     */
    private array $registry = [];

    public function keys(): array
    {
        return array_keys($this->registry);
    }

    public function all(): array
    {
        return $this->registry;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->registry);
    }

    public function get(string $key): mixed
    {
        return $this->registry[$key] ?? null;
    }

    public function set(string $key, mixed $value): void
    {
        $this->registry[$key] = $value;
    }

    public function remove(string $key): void
    {
        unset($this->registry[$key]);
    }

    public function clear(): void
    {
        $this->registry = [];
    }

    public function isEmpty(): bool
    {
        return empty($this->registry);
    }

    /**
     * @return Traversable<string, mixed>
     */
    public function getIterator(): Traversable
    {
        return new \ArrayIterator($this->registry);
    }

    public function count(): int
    {
        return count($this->registry);
    }
}
