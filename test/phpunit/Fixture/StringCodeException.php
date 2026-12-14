<?php

declare(strict_types=1);

namespace ArpTest\Container\Fixture;

final class StringCodeException extends \PDOException
{
    public function __construct()
    {
        parent::__construct('Sensitive database detail');

        $this->code = '42S02';
    }
}
