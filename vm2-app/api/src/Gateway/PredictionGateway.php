<?php

declare(strict_types=1);

namespace App\Gateway;

use App\Model\Prediction;

class PredictionGateway extends TableDataGateway
{
    protected function getSelectStatement(): string
    {
        return 'SELECT p.id, p.user_id, p.race_id, p.points_awarded,
                       ra.name, ra.track, ra.laps, ra.scheduled_at, ra.status, ra.started_at, ra.finished_at,
                       p.p1_rider_id, r1.number AS p1_number, CONCAT(r1.first_name, \' \', r1.last_name) AS p1_name, t1.color AS p1_color,
                       p.p2_rider_id, r2.number AS p2_number, CONCAT(r2.first_name, \' \', r2.last_name) AS p2_name, t2.color AS p2_color,
                       p.p3_rider_id, r3.number AS p3_number, CONCAT(r3.first_name, \' \', r3.last_name) AS p3_name, t3.color AS p3_color
                FROM predictions p
                INNER JOIN races ra ON ra.id = p.race_id
                INNER JOIN riders r1 ON r1.id = p.p1_rider_id
                INNER JOIN teams t1 ON t1.id = r1.team_id
                INNER JOIN riders r2 ON r2.id = p.p2_rider_id
                INNER JOIN teams t2 ON t2.id = r2.team_id
                INNER JOIN riders r3 ON r3.id = p.p3_rider_id
                INNER JOIN teams t3 ON t3.id = r3.team_id';
    }

    protected function getPrimaryKeyName(): string
    {
        return 'p.id';
    }

    protected function getDefaultOrder(): string
    {
        return 'ra.scheduled_at DESC, p.id DESC';
    }

    protected function createModel(array $row): Prediction
    {
        return Prediction::fromRow($row);
    }

    public function findByUser(int $userId): array
    {
        return $this->findBy('p.user_id = :user_id', [':user_id' => $userId]);
    }

    public function findForRace(int $userId, int $raceId): ?Prediction
    {
        $predictions = $this->findBy(
            'p.user_id = :user_id AND p.race_id = :race_id',
            [':user_id' => $userId, ':race_id' => $raceId]
        );

        return $predictions[0] ?? null;
    }

    public function lockRaceStatus(int $raceId): ?string
    {
        $row = $this->db->fetchOne('SELECT status FROM races WHERE id = :id FOR UPDATE', [':id' => $raceId]);

        return $row['status'] ?? null;
    }

    public function enteredRiderIds(int $raceId): array
    {
        $rows = $this->db->fetchAll('SELECT rider_id FROM race_entries WHERE race_id = :race_id', [':race_id' => $raceId]);

        return array_map(fn (array $row): int => (int) $row['rider_id'], $rows);
    }

    public function picksForRace(int $raceId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT id, p1_rider_id, p2_rider_id, p3_rider_id FROM predictions WHERE race_id = :race_id',
            [':race_id' => $raceId]
        );

        $picks = [];
        foreach ($rows as $row) {
            $picks[(int) $row['id']] = [(int) $row['p1_rider_id'], (int) $row['p2_rider_id'], (int) $row['p3_rider_id']];
        }

        return $picks;
    }

    public function awardPoints(int $predictionId, int $points): void
    {
        $this->db->execute(
            'UPDATE predictions SET points_awarded = :points WHERE id = :id',
            [':points' => $points, ':id' => $predictionId]
        );
    }

    public function clearPoints(int $raceId): void
    {
        $this->db->execute(
            'UPDATE predictions SET points_awarded = NULL WHERE race_id = :race_id',
            [':race_id' => $raceId]
        );
    }

    public function save(int $userId, int $raceId, int $first, int $second, int $third): void
    {
        $this->db->execute(
            'INSERT INTO predictions (user_id, race_id, p1_rider_id, p2_rider_id, p3_rider_id)
             VALUES (:user_id, :race_id, :p1, :p2, :p3)
             ON DUPLICATE KEY UPDATE p1_rider_id = :new_p1, p2_rider_id = :new_p2, p3_rider_id = :new_p3',
            [
                ':user_id' => $userId,
                ':race_id' => $raceId,
                ':p1' => $first,
                ':p2' => $second,
                ':p3' => $third,
                ':new_p1' => $first,
                ':new_p2' => $second,
                ':new_p3' => $third,
            ]
        );
    }
}
