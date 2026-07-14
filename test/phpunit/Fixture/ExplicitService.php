<?php

declare(strict_types=1);

namespace ArpTest\Container\Fixture;

final readonly class ExplicitService
{
    /**
     * @param array<array-key, mixed>|null $options
     */
    public function __construct(public ?array $options = null)
    {
    }
}
