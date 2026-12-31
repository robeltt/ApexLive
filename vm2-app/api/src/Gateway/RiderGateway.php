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
}