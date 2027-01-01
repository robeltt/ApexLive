<?php

declare(strict_types=1);

namespace App\Gateway;

use App\Model\Team;

class TeamGateway extends TableDataGateway
{
    protected function getSelectStatement(): string
    {
        return 'SELECT id, name, maker, color FROM teams';
    }

    protected function getPrimaryKeyName(): string
    {
        return 'id';
    }

    protected function getDefaultOrder(): string
    {
        return 'name';
    }

    protected function createModel(array $row): Team
    {
        return Team::fromRow($row);
    }

    public function insert(string $name, string $maker, string $color): int
    {
        $this->db->execute(
            'INSERT INTO teams (name, maker, color) VALUES (:name, :maker, :color)',
            [':name' => $name, ':maker' => $maker, ':color' => $color]
        );

        return $this->db->lastInsertId();
    }

    public function update(int $id, string $name, string $maker, string $color): void
    {
        $this->db->execute(
            'UPDATE teams SET name = :name, maker = :maker, color = :color WHERE id = :id',
            [':name' => $name, ':maker' => $maker, ':color' => $color, ':id' => $id]
        );
    }

    public function delete(int $id): void
    {
        $this->db->execute('DELETE FROM teams WHERE id = :id', [':id' => $id]);
    }

    public function riderCount(int $id): int
    {
        $row = $this->db->fetchOne('SELECT COUNT(*) AS riders FROM riders WHERE team_id = :id', [':id' => $id]);

        return (int) ($row['riders'] ?? 0);
    }
}