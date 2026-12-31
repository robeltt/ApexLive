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
}