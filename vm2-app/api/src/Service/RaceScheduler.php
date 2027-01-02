<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\HttpException;
use App\Gateway\RaceGateway;
use App\Model\Race;

class RaceScheduler
{
    public function __construct(private RaceGateway $races, private RaceService $raceService)
    {
    }

    public function run(): array
    {
        $live = $this->races->findLive();
        if ($live !== null) {
            return $this->raceService->isOverdue($live) ? [$this->rescue($live)] : [];
        }

        $due = $this->races->findDue(RaceService::MIN_RIDERS);

        return $due !== null ? [$this->start($due)] : [];
    }

    private function start(Race $race): string
    {
        try {
            $this->raceService->start($race->getId());
        } catch (HttpException $e) {
            return $race->getName() . ' could not start: ' . $e->getMessage();
        }

        return $race->getName() . ' started on schedule.';
    }

    private function rescue(Race $race): string
    {
        try {
            $this->raceService->finalize($race->getId());

            return $race->getName() . ' was still live after its last lap. Its results are saved now.';
        } catch (HttpException) {
            $this->raceService->abort($race->getId());

            return $race->getName() . ' stopped before the end, so it was aborted and scheduled again.';
        }
    }
}
