<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Cache;
use App\Gateway\RiderGateway;

class RiderCatalog
{
    private const ACTIVE_KEY = 'riders.active';
    private const CACHE_SECONDS = 60;

    public function __construct(private RiderGateway $riders, private Cache $cache)
    {
    }

    public function search(?int $teamId, ?string $nationality, ?string $text): array
    {
        if ($teamId === null && $nationality === null && $text === null) {
            return $this->cache->remember(
                self::ACTIVE_KEY,
                self::CACHE_SECONDS,
                fn (): array => $this->riders->search(null, null, null, true)
            );
        }

        return $this->riders->search($teamId, $nationality, $text, true);
    }

    public function clear(): void
    {
        $this->cache->delete(self::ACTIVE_KEY);
    }
}
