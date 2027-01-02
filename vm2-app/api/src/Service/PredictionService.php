<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\HttpException;
use App\Core\NotFoundException;
use App\Core\ValidationException;
use App\Db\DatabaseAdapter;
use App\Gateway\PredictionGateway;
use App\Model\Prediction;
use App\Model\Race;
use Throwable;

class PredictionService
{
    private const FIELDS = ['p1_rider_id', 'p2_rider_id', 'p3_rider_id'];

    public function __construct(private DatabaseAdapter $db, private PredictionGateway $predictions)
    {
    }

    public function save(int $userId, int $raceId, array $input): Prediction
    {
        $picks = $this->validatedPicks($input);

        $this->db->beginTransaction();
        try {
            $this->requireOpen($this->predictions->lockRaceStatus($raceId));
            $this->requireEntered($picks, $this->predictions->enteredRiderIds($raceId));
            $this->predictions->save($userId, $raceId, ...array_values($picks));
            $prediction = $this->predictions->findForRace($userId, $raceId);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return $prediction;
    }

    private function validatedPicks(array $input): array
    {
        $picks = [];
        $errors = [];

        foreach (self::FIELDS as $field) {
            $riderId = filter_var($input[$field] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($riderId === false) {
                $errors[$field] = 'Choose a rider.';
            } elseif (in_array($riderId, $picks, true)) {
                $errors[$field] = 'Choose a different rider for each place.';
            } else {
                $picks[$field] = $riderId;
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return $picks;
    }

    private function requireOpen(?string $status): void
    {
        if ($status === null) {
            throw new NotFoundException('Race not found.');
        }
        if ($status === Race::STATUS_CANCELLED) {
            throw new HttpException(409, 'This race was cancelled.');
        }
        if ($status !== Race::STATUS_SCHEDULED) {
            throw new HttpException(409, 'Predictions are closed because the race has started.');
        }
    }

    private function requireEntered(array $picks, array $enteredIds): void
    {
        $errors = [];
        foreach ($picks as $field => $riderId) {
            if (!in_array($riderId, $enteredIds, true)) {
                $errors[$field] = 'This rider is not in the race.';
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }
    }
}
