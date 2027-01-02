<?php

declare(strict_types=1);

namespace App\Gateway;

use App\Model\Race;
use Throwable;

class RaceGateway extends TableDataGateway
{
    protected function getSelectStatement(): string
    {
        return 'SELECT ra.id, ra.name, ra.track, ra.laps, ra.scheduled_at, ra.status, ra.started_at, ra.finished_at,
                       (SELECT COUNT(*) FROM race_entries e WHERE e.race_id = ra.id) AS entry_count
                FROM races ra';
    }

    protected function getPrimaryKeyName(): string
    {
        return 'ra.id';
    }

    protected function getDefaultOrder(): string
    {
        return 'ra.scheduled_at DESC';
    }

    protected function createModel(array $row): Race
    {
        return Race::fromRow($row);
    }

    public function insert(string $name, string $track, int $laps, string $scheduledAt): int
    {
        $this->db->execute(
            'INSERT INTO races (name, track, laps, scheduled_at) VALUES (:name, :track, :laps, :scheduled_at)',
            [':name' => $name, ':track' => $track, ':laps' => $laps, ':scheduled_at' => $scheduledAt]
        );

        return $this->db->lastInsertId();
    }

    public function update(int $id, string $name, string $track, int $laps, string $scheduledAt): void
    {
        $this->db->execute(
            'UPDATE races SET name = :name, track = :track, laps = :laps, scheduled_at = :scheduled_at WHERE id = :id',
            [':name' => $name, ':track' => $track, ':laps' => $laps, ':scheduled_at' => $scheduledAt, ':id' => $id]
        );
    }

    public function delete(int $id): void
    {
        $this->db->execute('DELETE FROM races WHERE id = :id', [':id' => $id]);
    }

    public function entries(int $raceId): array
    {
        return $this->db->fetchAll(
            'SELECT e.rider_id, e.grid_pos, e.final_pos, e.total_time, e.points,
                    r.number, CONCAT(r.first_name, \' \', r.last_name) AS rider_name,
                    t.name AS team_name, t.color AS team_color
             FROM race_entries e
             INNER JOIN riders r ON r.id = e.rider_id
             INNER JOIN teams t ON t.id = r.team_id
             WHERE e.race_id = :race_id
             ORDER BY e.final_pos IS NULL, e.final_pos, e.grid_pos IS NULL, e.grid_pos, r.number',
            [':race_id' => $raceId]
        );
    }

    public function findByStatus(?string $status): array
    {
        if ($status === null) {
            return $this->findAll();
        }

        return $this->findBy('ra.status = :status', [':status' => $status]);
    }

    public function winners(): array
    {
        $rows = $this->db->fetchAll(
            'SELECT e.race_id, r.id AS rider_id, r.number, CONCAT(r.first_name, \' \', r.last_name) AS rider_name, t.color AS team_color
             FROM race_entries e
             INNER JOIN riders r ON r.id = e.rider_id
             INNER JOIN teams t ON t.id = r.team_id
             WHERE e.final_pos = 1'
        );

        $winners = [];
        foreach ($rows as $row) {
            $winners[(int) $row['race_id']] = [
                'rider_id' => (int) $row['rider_id'],
                'number' => (int) $row['number'],
                'rider_name' => $row['rider_name'],
                'team_color' => $row['team_color'],
            ];
        }

        return $winners;
    }

    public function classification(int $raceId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT e.rider_id, e.grid_pos, e.final_pos, e.total_time, e.points,
                    r.number, CONCAT(r.first_name, \' \', r.last_name) AS rider_name,
                    t.name AS team_name, t.color AS team_color,
                    lb.laps_done, lb.best_lap
             FROM race_entries e
             INNER JOIN riders r ON r.id = e.rider_id
             INNER JOIN teams t ON t.id = r.team_id
             LEFT JOIN v_race_leaderboard lb ON lb.race_id = e.race_id AND lb.rider_id = e.rider_id
             WHERE e.race_id = :race_id
             ORDER BY e.final_pos IS NULL, e.final_pos, e.grid_pos IS NULL, e.grid_pos, r.number',
            [':race_id' => $raceId]
        );

        return array_map(fn (array $row): array => [
            'rider_id' => (int) $row['rider_id'],
            'number' => (int) $row['number'],
            'rider_name' => $row['rider_name'],
            'team_name' => $row['team_name'],
            'team_color' => $row['team_color'],
            'grid_pos' => $row['grid_pos'] !== null ? (int) $row['grid_pos'] : null,
            'final_pos' => $row['final_pos'] !== null ? (int) $row['final_pos'] : null,
            'total_time' => $row['total_time'] !== null ? (float) $row['total_time'] : null,
            'points' => (int) $row['points'],
            'laps_done' => (int) ($row['laps_done'] ?? 0),
            'best_lap' => $row['best_lap'] !== null ? (float) $row['best_lap'] : null,
        ], $rows);
    }

    public function replaceEntries(int $raceId, array $entries): void
    {
        $this->db->beginTransaction();
        try {
            $this->db->execute('DELETE FROM race_entries WHERE race_id = :race_id', [':race_id' => $raceId]);
            foreach ($entries as $entry) {
                $this->db->execute(
                    'INSERT INTO race_entries (race_id, rider_id, grid_pos) VALUES (:race_id, :rider_id, :grid_pos)',
                    [':race_id' => $raceId, ':rider_id' => $entry['rider_id'], ':grid_pos' => $entry['grid_pos']]
                );
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function findLive(): ?Race
    {
        return $this->findByStatus(Race::STATUS_LIVE)[0] ?? null;
    }

    public function findDue(int $minRiders): ?Race
    {
        $races = $this->findBy(
            'ra.status = \'scheduled\' AND ra.scheduled_at <= UTC_TIMESTAMP()
             AND (SELECT COUNT(*) FROM race_entries g WHERE g.race_id = ra.id AND g.grid_pos IS NOT NULL) >= :min_riders',
            [':min_riders' => $minRiders]
        );

        return $races === [] ? null : $races[count($races) - 1];
    }

    public function lockAll(): void
    {
        $this->db->fetchAll('SELECT id FROM races ORDER BY id FOR UPDATE');
    }

    public function startingGrid(int $raceId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT r.id, r.number, CONCAT(r.first_name, \' \', r.last_name) AS name, r.base_pace, e.grid_pos
             FROM race_entries e
             INNER JOIN riders r ON r.id = e.rider_id
             WHERE e.race_id = :race_id AND e.grid_pos IS NOT NULL
             ORDER BY e.grid_pos',
            [':race_id' => $raceId]
        );

        return array_map(fn (array $row): array => [
            'id' => (int) $row['id'],
            'number' => (int) $row['number'],
            'name' => $row['name'],
            'pace' => (float) $row['base_pace'],
            'grid_pos' => (int) $row['grid_pos'],
        ], $rows);
    }

    public function markLive(int $raceId): void
    {
        $this->db->execute(
            'UPDATE races
             SET status = \'live\', scheduled_at = LEAST(scheduled_at, UTC_TIMESTAMP()), started_at = UTC_TIMESTAMP(), finished_at = NULL
             WHERE id = :id',
            [':id' => $raceId]
        );
    }

    public function reschedule(int $raceId, string $scheduledAt): void
    {
        $this->db->execute(
            'UPDATE races
             SET status = \'scheduled\', scheduled_at = :scheduled_at, started_at = NULL, finished_at = NULL
             WHERE id = :id',
            [':scheduled_at' => $scheduledAt, ':id' => $raceId]
        );
    }

    public function finishingOrder(int $raceId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT lb.rider_id, lb.laps_done, lb.total_time
             FROM v_race_leaderboard lb
             INNER JOIN race_entries e ON e.race_id = lb.race_id AND e.rider_id = lb.rider_id
             WHERE lb.race_id = :race_id
             ORDER BY lb.laps_done DESC, lb.total_time, e.grid_pos',
            [':race_id' => $raceId]
        );

        return array_map(fn (array $row): array => [
            'rider_id' => (int) $row['rider_id'],
            'laps_done' => (int) $row['laps_done'],
            'total_time' => $row['total_time'],
        ], $rows);
    }

    public function saveResult(int $raceId, int $riderId, ?int $finalPos, ?string $totalTime, int $points): void
    {
        $this->db->execute(
            'UPDATE race_entries SET final_pos = :final_pos, total_time = :total_time, points = :points
             WHERE race_id = :race_id AND rider_id = :rider_id',
            [
                ':final_pos' => $finalPos,
                ':total_time' => $totalTime,
                ':points' => $points,
                ':race_id' => $raceId,
                ':rider_id' => $riderId,
            ]
        );
    }

    public function clearResults(int $raceId): void
    {
        $this->db->execute(
            'UPDATE race_entries SET final_pos = NULL, total_time = NULL, points = 0 WHERE race_id = :race_id',
            [':race_id' => $raceId]
        );
    }

    public function markFinished(int $raceId): void
    {
        $this->db->execute(
            'UPDATE races SET status = \'finished\', finished_at = UTC_TIMESTAMP() WHERE id = :id',
            [':id' => $raceId]
        );
    }

    public function deleteRaceData(int $raceId): void
    {
        foreach (['laps', 'personal_best_log', 'race_events'] as $table) {
            $this->db->execute("DELETE FROM $table WHERE race_id = :race_id", [':race_id' => $raceId]);
        }
    }

    public function activeRiderIds(): array
    {
        $rows = $this->db->fetchAll('SELECT id FROM riders WHERE is_active = TRUE');

        return array_map(fn (array $row): int => (int) $row['id'], $rows);
    }
}
