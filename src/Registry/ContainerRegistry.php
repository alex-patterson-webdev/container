<?php

declare(strict_types=1);

namespace Arp\Container\Registry;

final class ContainerRegistry implements ContainerRegistryInterface
{
    public function __construct(
        private ?RegistryInterface $aliases = null,
        private ?RegistryInterface $services = null,
        private ?RegistryInterface $factories = null,
        private ?RegistryInterface $factoryClasses = null,
        private ?RegistryInterface $requested = null,
    ) {
    }

    public function aliases(): RegistryInterface
    {
        if (!isset($this->aliases)) {
            $this->aliases = new Registry();
        }
        return $this->aliases;
    }

    public function services(): RegistryInterface
    {
        if (!isset($this->services)) {
            $this->services = new Registry();
        }
        return $this->services;
    }

    public function factories(): RegistryInterface
    {
        if (!isset($this->factories)) {
            $this->factories = new Registry();
        }
        return $this->factories;
    }

    public function factoryClasses(): RegistryInterface
    {
        if (!isset($this->factoryClasses)) {
            $this->factoryClasses = new Registry();
        }
        return $this->factoryClasses;
    }

    public function requested(): RegistryInterface
    {
        if (!isset($this->requested)) {
            $this->requested = new Registry();
        }
        return $this->requested;
    }
}
