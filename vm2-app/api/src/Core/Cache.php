<?php

declare(strict_types=1);

namespace App\Core;

use Closure;

class Cache
{
    private bool $enabled;

    public function __construct(private string $prefix = 'apexlive:')
    {
        $this->enabled = function_exists('apcu_enabled') && apcu_enabled();
    }

    public function remember(string $key, int $seconds, Closure $load): mixed
    {
        if (!$this->enabled) {
            return $load();
        }

        $value = apcu_fetch($this->prefix . $key, $found);
        if ($found) {
            return $value;
        }

        $value = $load();
        apcu_store($this->prefix . $key, $value, $seconds);

        return $value;
    }

    public function delete(string ...$keys): void
    {
        if (!$this->enabled) {
            return;
        }

        foreach ($keys as $key) {
            apcu_delete($this->prefix . $key);
        }
    }
}
