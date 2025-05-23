<?php

declare(strict_types=1);

namespace Arp\Container\Registry;

interface ContainerRegistryInterface
{
    public function aliases(): RegistryInterface;

    public function services(): RegistryInterface;

    public function factories(): RegistryInterface;

    public function factoryClasses(): RegistryInterface;

    public function requested(): RegistryInterface;
}
