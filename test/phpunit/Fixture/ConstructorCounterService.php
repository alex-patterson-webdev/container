<?php

declare(strict_types=1);

namespace ArpTest\Container\Fixture;

final class ConstructorCounterService
{
    public static int $constructions = 0;

    public function __construct()
    {
        ++self::$constructions;
    }

    public static function reset(): void
    {
        self::$constructions = 0;
    }
}
