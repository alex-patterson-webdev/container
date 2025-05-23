<?php

declare(strict_types=1);

namespace Arp\Container\Registry;

interface RegistryInterface extends \Countable, \IteratorAggregate
{
    public function keys(): array;

    public function all(): array;

    public function has(string $key): bool;

    public function get(string $key): mixed;

    public function set(string $key, mixed $value): void;

    public function remove(string $key): void;

    public function clear(): void;

    public function isEmpty(): bool;
}
