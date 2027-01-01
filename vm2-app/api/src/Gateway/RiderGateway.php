<?php

declare(strict_types=1);

namespace App\Gateway;

use App\Model\Rider;

class RiderGateway extends TableDataGateway
{
    protected function getSelectStatement(): string
    {
        return 'SELECT r.id, r.number, r.first_name, r.last_name, r.team_id, r.nationality, r.birth_date,
                       r.base_pace, r.photo_path, r.is_active,
                       t.name AS team_name, t.maker AS team_maker, t.color AS team_color
                FROM riders r
                INNER JOIN teams t ON t.id = r.team_id';
    }

    protected function getPrimaryKeyName(): string
    {
        return 'r.id';
    }

    protected function getDefaultOrder(): string
    {
        return 'r.number';
    }

    protected function createModel(array $row): Rider
    {
        return Rider::fromRow($row);
    }

    public function search(?int $teamId, ?string $nationality, ?string $text, bool $activeOnly): array
    {
        $conditions = ['1 = 1'];
        $params = [];

        if ($teamId !== null) {
            $conditions[] = 'r.team_id = :team_id';
            $params[':team_id'] = $teamId;
        }
        if ($nationality !== null) {
            $conditions[] = 'r.nationality = :nationality';
            $params[':nationality'] = $nationality;
        }
        if ($text !== null) {
            $conditions[] = '(r.first_name LIKE :text_first OR r.last_name LIKE :text_last)';
            $params[':text_first'] = '%' . $text . '%';
            $params[':text_last'] = '%' . $text . '%';
        }
        if ($activeOnly) {
            $conditions[] = 'r.is_active = TRUE';
        }

        return $this->findBy(implode(' AND ', $conditions), $params);
    }

    public function insert(array $rider): int
    {
        $this->db->execute(
            'INSERT INTO riders (number, first_name, last_name, team_id, nationality, birth_date, base_pace, is_active)
             VALUES (:number, :first_name, :last_name, :team_id, :nationality, :birth_date, :base_pace, :is_active)',
            $this->params($rider)
        );

        return $this->db->lastInsertId();
    }

    public function update(int $id, array $rider): void
    {
        $this->db->execute(
            'UPDATE riders
             SET number = :number, first_name = :first_name, last_name = :last_name, team_id = :team_id,
                 nationality = :nationality, birth_date = :birth_date, base_pace = :base_pace, is_active = :is_active
             WHERE id = :id',
            $this->params($rider) + [':id' => $id]
        );
    }

    public function updatePhoto(int $id, ?string $photoPath): void
    {
        $this->db->execute('UPDATE riders SET photo_path = :photo_path WHERE id = :id', [':photo_path' => $photoPath, ':id' => $id]);
    }

    public function delete(int $id): void
    {
        $this->db->execute('DELETE FROM riders WHERE id = :id', [':id' => $id]);
    }

    public function entryCount(int $id): int
    {
        $row = $this->db->fetchOne('SELECT COUNT(*) AS entries FROM race_entries WHERE rider_id = :id', [':id' => $id]);

        return (int) ($row['entries'] ?? 0);
    }

    private function params(array $rider): array
    {
        return [
            ':number' => $rider['number'],
            ':first_name' => $rider['first_name'],
            ':last_name' => $rider['last_name'],
            ':team_id' => $rider['team_id'],
            ':nationality' => $rider['nationality'],
            ':birth_date' => $rider['birth_date'],
            ':base_pace' => (string) $rider['base_pace'],
            ':is_active' => $rider['is_active'],
        ];
    }
}