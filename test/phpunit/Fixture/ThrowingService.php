<?php

declare(strict_types=1);

namespace ArpTest\Container\Fixture;

final class ThrowingService
{
    public function __construct()
    {
        throw new \RuntimeException('Constructor secret', 456);
    }
}
