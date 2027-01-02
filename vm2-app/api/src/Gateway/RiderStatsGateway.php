<?php

declare(strict_types=1);

namespace App\Gateway;

use App\Db\DatabaseAdapter;

class RiderStatsGateway
{
    private const ISO_FORMAT = '%Y-%m-%dT%H:%i:%sZ';

    public function __construct(private DatabaseAdapter $db)
    {
    }

    public function summary(int $riderId): array
    {
        $row = $this->db->fetchOne(
            'SELECT c.races, c.points, c.wins, c.podiums,
                    (SELECT COUNT(*) + 1 FROM v_championship other WHERE other.points > c.points) AS position,
                    (SELECT MIN(l.lap_time)
                     FROM laps l
                     INNER JOIN races ra ON ra.id = l.race_id AND ra.status = \'finished\'
                     WHERE l.rider_id = c.rider_id) AS best_lap
             FROM v_championship c
             WHERE c.rider_id = :rider_id',
            [':rider_id' => $riderId]
        );

        $races = (int) ($row['races'] ?? 0);

        return [
            'races' => $races,
            'points' => (int) ($row['points'] ?? 0),
            'wins' => (int) ($row['wins'] ?? 0),
            'podiums' => (int) ($row['podiums'] ?? 0),
            'position' => $races > 0 ? (int) $row['position'] : null,
            'best_lap' => isset($row['best_lap']) ? (float) $row['best_lap'] : null,
        ];
    }

    public function results(int $riderId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT ra.id AS race_id, ra.name AS race_name, ra.track,
                    DATE_FORMAT(ra.scheduled_at, :iso_format) AS scheduled_at,
                    e.grid_pos, e.final_pos, e.points, e.total_time,
                    (SELECT MIN(l.lap_time) FROM laps l WHERE l.race_id = e.race_id AND l.rider_id = e.rider_id) AS best_lap
             FROM race_entries e
             INNER JOIN races ra ON ra.id = e.race_id AND ra.status = \'finished\'
             WHERE e.rider_id = :rider_id
             ORDER BY ra.scheduled_at DESC',
            [':iso_format' => self::ISO_FORMAT, ':rider_id' => $riderId]
        );

        return array_map(fn (array $row): array => [
            'race_id' => (int) $row['race_id'],
            'race_name' => $row['race_name'],
            'track' => $row['track'],
            'scheduled_at' => $row['scheduled_at'],
            'grid_pos' => $row['grid_pos'] !== null ? (int) $row['grid_pos'] : null,
            'final_pos' => $row['final_pos'] !== null ? (int) $row['final_pos'] : null,
            'points' => (int) $row['points'],
            'total_time' => $row['total_time'] !== null ? (float) $row['total_time'] : null,
            'best_lap' => $row['best_lap'] !== null ? (float) $row['best_lap'] : null,
        ], $rows);
    }

    public function personalBests(int $riderId, int $limit): array
    {
        $rows = $this->db->fetchAll(
            'SELECT pb.race_id, ra.name AS race_name, pb.lap, pb.lap_time,
                    DATE_FORMAT(pb.logged_at, :iso_format) AS logged_at
             FROM personal_best_log pb
             INNER JOIN races ra ON ra.id = pb.race_id
             WHERE pb.rider_id = :rider_id
             ORDER BY pb.logged_at DESC, pb.id DESC
             LIMIT :row_limit',
            [':iso_format' => self::ISO_FORMAT, ':rider_id' => $riderId, ':row_limit' => $limit]
        );

        return array_map(fn (array $row): array => [
            'race_id' => (int) $row['race_id'],
            'race_name' => $row['race_name'],
            'lap' => (int) $row['lap'],
            'lap_time' => (float) $row['lap_time'],
            'logged_at' => $row['logged_at'],
        ], $rows);
    }

    public function lapReport(int $raceId, int $riderId): array
    {
        $rows = $this->db->fetchAll('CALL rider_report(:race_id, :rider_id)', [':race_id' => $raceId, ':rider_id' => $riderId]);

        return array_map(fn (array $row): array => [
            'lap' => (int) $row['lap'],
            'lap_time' => (float) $row['lap_time'],
            'sector1' => $row['sector1'] !== null ? (float) $row['sector1'] : null,
            'sector2' => $row['sector2'] !== null ? (float) $row['sector2'] : null,
            'sector3' => $row['sector3'] !== null ? (float) $row['sector3'] : null,
            'gap_to_best' => (float) $row['gap_to_best'],
            'is_personal_best' => (bool) $row['is_personal_best'],
        ], $rows);
    }
}
