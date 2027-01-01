<?php

declare(strict_types=1);

namespace App\Gateway;

use App\Db\DatabaseAdapter;

class StatsGateway
{
    private const ISO = '%Y-%m-%dT%H:%i:%sZ';

    public function __construct(private DatabaseAdapter $db)
    {
    }

    public function counters(): array
    {
        $row = $this->db->fetchOne(
            'SELECT (SELECT COUNT(*) FROM users) AS users,
                    (SELECT COUNT(*) FROM riders WHERE is_active = TRUE) AS active_riders,
                    (SELECT COUNT(*) FROM riders) AS riders,
                    (SELECT COUNT(*) FROM teams) AS teams,
                    (SELECT COUNT(*) FROM races) AS races,
                    (SELECT COUNT(*) FROM races WHERE status = \'finished\') AS finished_races,
                    (SELECT COUNT(*) FROM predictions) AS predictions'
        );

        return array_map('intval', $row ?? []);
    }

    public function nextRace(): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, name, track, laps, DATE_FORMAT(scheduled_at, :iso) AS scheduled_at,
                    (SELECT COUNT(*) FROM race_entries e WHERE e.race_id = races.id) AS entries
             FROM races
             WHERE status = \'scheduled\' AND scheduled_at >= UTC_TIMESTAMP()
             ORDER BY scheduled_at
             LIMIT 1',
            [':iso' => self::ISO]
        );
    }

    public function liveRace(): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, name, track, laps, DATE_FORMAT(started_at, :iso) AS started_at,
                    (SELECT COALESCE(MAX(l.lap), 0) FROM laps l WHERE l.race_id = races.id) AS current_lap
             FROM races
             WHERE status = \'live\'
             ORDER BY started_at DESC
             LIMIT 1',
            [':iso' => self::ISO]
        );
    }

    public function lastWinner(): ?array
    {
        return $this->db->fetchOne(
            'SELECT ra.id AS race_id, ra.name AS race_name, DATE_FORMAT(ra.finished_at, :iso) AS finished_at,
                    r.id AS rider_id, r.number, CONCAT(r.first_name, \' \', r.last_name) AS rider_name,
                    t.name AS team_name, t.color AS team_color, e.total_time
             FROM races ra
             INNER JOIN race_entries e ON e.race_id = ra.id AND e.final_pos = 1
             INNER JOIN riders r ON r.id = e.rider_id
             INNER JOIN teams t ON t.id = r.team_id
             WHERE ra.status = \'finished\'
             ORDER BY ra.finished_at DESC
             LIMIT 1',
            [':iso' => self::ISO]
        );
    }

    public function failedLoginsSince(int $hours): int
    {
        $row = $this->db->fetchOne(
            'SELECT COUNT(*) AS failures
             FROM login_attempts
             WHERE success = FALSE AND attempted_at > UTC_TIMESTAMP() - INTERVAL :hours HOUR',
            [':hours' => $hours]
        );

        return (int) ($row['failures'] ?? 0);
    }

    public function recentFailedLogins(int $limit): array
    {
        return $this->db->fetchAll(
            'SELECT username, ip, DATE_FORMAT(attempted_at, :iso) AS attempted_at
             FROM login_attempts
             WHERE success = FALSE
             ORDER BY attempted_at DESC, id DESC
             LIMIT :limit',
            [':iso' => self::ISO, ':limit' => $limit]
        );
    }
}