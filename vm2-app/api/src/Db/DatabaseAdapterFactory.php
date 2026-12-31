<?php

declare(strict_types=1);

namespace App\Db;

use InvalidArgumentException;

class DatabaseAdapterFactory
{
    public const READ = 'read';
    public const WRITE = 'write';

    public static function create(string $role): DatabaseAdapter
    {
        $prefix = match ($role) {
            self::READ => 'DB_READ',
            self::WRITE => 'DB_WRITE',
            default => throw new InvalidArgumentException("Unknown database role: $role"),
        };

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            self::env('DB_HOST'),
            self::env('DB_PORT'),
            self::env('DB_NAME')
        );

        return new PdoAdapter($dsn, self::env($prefix . '_USER'), self::env($prefix . '_PASSWORD'));
    }

    private static function env(string $name): string
    {
        return (string) getenv($name);
    }
}