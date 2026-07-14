<?php

declare(strict_types=1);

namespace Arp\Container\Registry;

/**
 * @extends \IteratorAggregate<string, mixed>
 */
interface RegistryInterface extends \Countable, \IteratorAggregate
{
    /**
     * @return list<string>
     */
    public function keys(): array;

    /**
     * @return array<string, mixed>
     */
    public function all(): array;

    public function has(string $key): bool;

    public function get(string $key): mixed;

    public function set(string $key, mixed $value): void;

    public function remove(string $key): void;

    public function clear(): void;

    public function isEmpty(): bool;
}
