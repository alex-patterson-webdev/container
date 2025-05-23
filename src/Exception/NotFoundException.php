<?php

declare(strict_types=1);

namespace Arp\Container\Exception;

use Psr\Container\NotFoundExceptionInterface;

final class NotFoundException extends RuntimeException implements NotFoundExceptionInterface
{
}
