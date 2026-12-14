<?php

declare(strict_types=1);

namespace ArpTest\Container\Fixture;

final class StringCodeThrowingService
{
    public function __construct()
    {
        throw new StringCodeException();
    }
}
