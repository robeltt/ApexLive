<?php

declare(strict_types=1);

namespace App\Gateway;

use App\Db\DatabaseAdapter;

class StandingsGateway
{
    public function __construct(private DatabaseAdapter $db)
    {
    }

    public function riders(): array
    {
        $rows = $this->db->fetchAll(
            'SELECT RANK() OVER (ORDER BY c.points DESC) AS position,
                    c.rider_id, c.number, c.rider_name, c.team_name, c.team_color,
                    c.races, c.points, c.wins, c.podiums
             FROM v_championship c
             INNER JOIN riders r ON r.id = c.rider_id
             WHERE r.is_active = TRUE OR c.races > 0
             ORDER BY c.points DESC, c.wins DESC, c.podiums DESC, c.number'
        );

        return array_map(fn (array $row): array => [
            'position' => (int) $row['races'] > 0 ? (int) $row['position'] : null,
            'rider_id' => (int) $row['rider_id'],
            'number' => (int) $row['number'],
            'rider_name' => $row['rider_name'],
            'team_name' => $row['team_name'],
            'team_color' => $row['team_color'],
            'races' => (int) $row['races'],
            'points' => (int) $row['points'],
            'wins' => (int) $row['wins'],
            'podiums' => (int) $row['podiums'],
        ], $rows);
    }

    public function predictors(int $limit): array
    {
        $rows = $this->db->fetchAll(
            'SELECT RANK() OVER (ORDER BY p.points DESC) AS position,
                    p.username, p.predictions, p.points
             FROM v_predictor_leaderboard p
             INNER JOIN users u ON u.id = p.user_id
             WHERE u.is_active = TRUE
             ORDER BY p.points DESC, p.predictions, p.username
             LIMIT :row_limit',
            [':row_limit' => $limit]
        );

        return array_map(fn (array $row): array => [
            'position' => (int) $row['position'],
            'username' => $row['username'],
            'predictions' => (int) $row['predictions'],
            'points' => (int) $row['points'],
        ], $rows);
    }
}
