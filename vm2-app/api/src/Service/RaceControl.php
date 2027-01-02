<?php

declare(strict_types=1);

namespace App\Service;

interface RaceControl
{
    public function start(array $race): void;

    public function stop(int $raceId): void;
}
