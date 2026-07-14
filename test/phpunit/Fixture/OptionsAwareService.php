<?php

declare(strict_types=1);

namespace ArpTest\Container\Fixture;

final readonly class OptionsAwareService
{
    /**
     * @param array<array-key, mixed> $options
     */
    public function __construct(public array $options)
    {
    }
}
