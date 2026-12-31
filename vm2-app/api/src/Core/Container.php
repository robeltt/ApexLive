<?php

declare(strict_types=1);

namespace App\Core;

use Closure;
use RuntimeException;

class Container
{
    private array $factories = [];
    private array $instances = [];

    public function set(string $id, Closure $factory): void
    {
        $this->factories[$id] = $factory;
        unset($this->instances[$id]);
    }

    public function get(string $id): mixed
    {
        if (!array_key_exists($id, $this->instances)) {
            if (!isset($this->factories[$id])) {
                throw new RuntimeException("Nothing is registered in the container as $id.");
            }
            $this->instances[$id] = ($this->factories[$id])($this);
        }

        return $this->instances[$id];
    }
}