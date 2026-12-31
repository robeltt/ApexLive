<?php

declare(strict_types=1);

namespace App\Db;

interface DatabaseAdapter
{
    public function fetchAll(string $sql, array $params = []): array;

    public function fetchOne(string $sql, array $params = []): ?array;

    public function execute(string $sql, array $params = []): int;

    public function lastInsertId(): int;

    public function beginTransaction(): void;

    public function commit(): void;

    public function rollBack(): void;
}