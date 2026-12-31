<?php

declare(strict_types=1);

namespace App\Gateway;

use App\Db\DatabaseAdapter;

abstract class TableDataGateway
{
    public function __construct(protected DatabaseAdapter $db)
    {
    }

    abstract protected function getSelectStatement(): string;

    abstract protected function getPrimaryKeyName(): string;

    abstract protected function getDefaultOrder(): string;

    abstract protected function createModel(array $row): object;

    public function findAll(): array
    {
        return $this->findBy('1 = 1');
    }

    public function findById(int $id): ?object
    {
        $rows = $this->findBy($this->getPrimaryKeyName() . ' = :id', [':id' => $id]);

        return $rows[0] ?? null;
    }

    protected function findBy(string $where, array $params = []): array
    {
        $sql = $this->getSelectStatement() . ' WHERE ' . $where . ' ORDER BY ' . $this->getDefaultOrder();
        $rows = $this->db->fetchAll($sql, $params);

        return array_map(fn (array $row): object => $this->createModel($row), $rows);
    }
}