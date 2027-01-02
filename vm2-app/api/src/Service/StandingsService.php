<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Cache;
use App\Gateway\StandingsGateway;

class StandingsService
{
    private const RIDERS_KEY = 'standings.riders';
    private const PREDICTORS_KEY = 'standings.predictors';
    private const CACHE_SECONDS = 60;
    private const PREDICTORS_LIMIT = 100;

    public function __construct(private StandingsGateway $standings, private Cache $cache)
    {
    }

    public function riders(): array
    {
        return $this->cache->remember(
            self::RIDERS_KEY,
            self::CACHE_SECONDS,
            fn (): array => $this->standings->riders()
        );
    }

    public function predictors(): array
    {
        return $this->cache->remember(
            self::PREDICTORS_KEY,
            self::CACHE_SECONDS,
            fn (): array => $this->standings->predictors(self::PREDICTORS_LIMIT)
        );
    }

    public function clear(): void
    {
        $this->cache->delete(self::RIDERS_KEY, self::PREDICTORS_KEY);
    }
}
