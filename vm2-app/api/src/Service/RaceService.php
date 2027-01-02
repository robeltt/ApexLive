<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\HttpException;
use App\Core\NotFoundException;
use App\Db\DatabaseAdapter;
use App\Gateway\PredictionGateway;
use App\Gateway\RaceGateway;
use App\Model\Race;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

class RaceService
{
    private const TIME_SCALE = 10;
    public const MIN_RIDERS = 2;

    private const LONGEST_LAP_SECONDS = 110;
    private const SPARE_SECONDS = 60;
    private const RESTART_DELAY = '+1 hour';

    public function __construct(
        private DatabaseAdapter $db,
        private RaceGateway $races,
        private RaceControl $control,
        private PredictionGateway $predictions,
        private ScoringService $scoring,
        private StandingsService $standings
    ) {
    }

    public function start(int $raceId): Race
    {
        return $this->inTransaction(function () use ($raceId): Race {
            $this->races->lockAll();
            $race = $this->existing($raceId);
            if (!$race->isScheduled()) {
                throw new HttpException(409, 'Only a scheduled race can be started.');
            }

            $live = $this->races->findLive();
            if ($live !== null) {
                throw new HttpException(409, $live->getName() . ' is still live. Only one race can run at a time.');
            }

            $riders = $this->races->startingGrid($raceId);
            if (count($riders) < self::MIN_RIDERS) {
                throw new HttpException(409, 'Put at least ' . self::MIN_RIDERS . ' riders on the grid before starting the race.');
            }

            $this->races->deleteRaceData($raceId);
            $this->races->markLive($raceId);
            $this->sendStart($race, $riders);

            return $this->existing($raceId);
        });
    }

    public function abort(int $raceId): Race
    {
        $race = $this->inTransaction(function () use ($raceId): Race {
            $this->races->lockAll();
            if (!$this->existing($raceId)->isLive()) {
                throw new HttpException(409, 'Only a live race can be aborted.');
            }

            return $this->scheduleAgain($raceId);
        });
        $this->sendStop($raceId);

        return $race;
    }

    public function reset(int $raceId): Race
    {
        $race = $this->inTransaction(function () use ($raceId): Race {
            $this->races->lockAll();
            if (!$this->existing($raceId)->isFinished()) {
                throw new HttpException(409, 'Only a finished race can be reset.');
            }

            $this->races->clearResults($raceId);
            $this->predictions->clearPoints($raceId);

            return $this->scheduleAgain($raceId);
        });
        $this->standings->clear();
        $this->sendStop($raceId);

        return $race;
    }

    public function finalize(int $raceId): Race
    {
        $race = $this->inTransaction(function () use ($raceId): Race {
            $this->races->lockAll();
            $race = $this->existing($raceId);
            if ($race->isFinished()) {
                return $race;
            }
            if (!$race->isLive()) {
                throw new HttpException(409, 'Only a live race can be finished.');
            }

            $order = $this->races->finishingOrder($raceId);
            if (($order[0]['laps_done'] ?? 0) < $race->getLaps()) {
                throw new HttpException(409, 'No rider has completed every lap yet.');
            }

            $this->saveResults($raceId, $order);
            $this->scorePredictions($raceId, array_column(array_slice($order, 0, 3), 'rider_id'));
            $this->races->markFinished($raceId);

            return $this->existing($raceId);
        });
        $this->standings->clear();

        return $race;
    }

    public function isOverdue(Race $race): bool
    {
        if (!$race->isLive() || $race->getStartedAt() === null) {
            return false;
        }

        $startedAt = new DateTimeImmutable($race->getStartedAt(), new DateTimeZone('UTC'));
        $longestRace = 2 * $race->getLaps() * self::LONGEST_LAP_SECONDS / self::TIME_SCALE + self::SPARE_SECONDS;

        return time() - $startedAt->getTimestamp() > $longestRace;
    }

    private function scheduleAgain(int $raceId): Race
    {
        $restart = new DateTimeImmutable(self::RESTART_DELAY, new DateTimeZone('UTC'));
        $this->races->deleteRaceData($raceId);
        $this->races->reschedule($raceId, $restart->format('Y-m-d H:i:s'));

        return $this->existing($raceId);
    }

    private function sendStop(int $raceId): void
    {
        try {
            $this->control->stop($raceId);
        } catch (Throwable $e) {
            error_log("Could not send the stop command for race $raceId: " . $e->getMessage());
        }
    }

    private function saveResults(int $raceId, array $order): void
    {
        foreach ($order as $index => $row) {
            $position = $row['laps_done'] > 0 ? $index + 1 : null;
            $points = $position !== null ? $this->scoring->racePoints($position) : 0;
            $this->races->saveResult($raceId, $row['rider_id'], $position, $row['total_time'], $points);
        }
    }

    private function scorePredictions(int $raceId, array $podium): void
    {
        foreach ($this->predictions->picksForRace($raceId) as $predictionId => $picks) {
            $this->predictions->awardPoints($predictionId, $this->scoring->predictionPoints($picks, $podium));
        }
    }

    private function sendStart(Race $race, array $riders): void
    {
        try {
            $this->control->start([
                'race_id' => $race->getId(),
                'name' => $race->getName(),
                'laps' => $race->getLaps(),
                'time_scale' => self::TIME_SCALE,
                'riders' => $riders,
            ]);
        } catch (Throwable $e) {
            error_log('Could not send the start command for race ' . $race->getId() . ': ' . $e->getMessage());
            throw new HttpException(503, 'The race could not be started because the message broker did not answer. Please try again.');
        }
    }

    private function existing(int $raceId): Race
    {
        $race = $this->races->findById($raceId);
        if (!$race instanceof Race) {
            throw new NotFoundException('Race not found.');
        }

        return $race;
    }

    private function inTransaction(callable $work): Race
    {
        $this->db->beginTransaction();
        try {
            $race = $work();
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return $race;
    }
}
