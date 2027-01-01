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

    public function activeRiderIds(): array
    {
        $rows = $this->db->fetchAll('SELECT id FROM riders WHERE is_active = TRUE');

        return array_map(fn (array $row): int => (int) $row['id'], $rows);
    }
}