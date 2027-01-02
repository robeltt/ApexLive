<?php

declare(strict_types=1);

namespace App\Gateway;

use App\Db\DatabaseAdapter;

class FavouriteGateway
{
    public function __construct(private DatabaseAdapter $db)
    {
    }

    public function riderIds(int $userId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT f.rider_id
             FROM favourites f
             INNER JOIN riders r ON r.id = f.rider_id
             WHERE f.user_id = :user_id AND r.is_active = TRUE
             ORDER BY r.number',
            [':user_id' => $userId]
        );

        return array_map(fn (array $row): int => (int) $row['rider_id'], $rows);
    }

    public function add(int $userId, int $riderId): void
    {
        $this->db->execute(
            'INSERT IGNORE INTO favourites (user_id, rider_id) VALUES (:user_id, :rider_id)',
            [':user_id' => $userId, ':rider_id' => $riderId]
        );
    }

    public function remove(int $userId, int $riderId): void
    {
        $this->db->execute(
            'DELETE FROM favourites WHERE user_id = :user_id AND rider_id = :rider_id',
            [':user_id' => $userId, ':rider_id' => $riderId]
        );
    }
}