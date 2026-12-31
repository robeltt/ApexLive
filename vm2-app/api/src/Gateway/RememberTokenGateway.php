<?php

declare(strict_types=1);

namespace App\Gateway;

use App\Db\DatabaseAdapter;

class RememberTokenGateway
{
    public function __construct(private DatabaseAdapter $db)
    {
    }

    public function create(int $userId, string $selector, string $validatorHash, string $expiresAt): void
    {
        $this->db->execute(
            'INSERT INTO remember_tokens (user_id, selector, validator_hash, expires_at)
             VALUES (:user_id, :selector, :validator_hash, :expires_at)',
            [':user_id' => $userId, ':selector' => $selector, ':validator_hash' => $validatorHash, ':expires_at' => $expiresAt]
        );
    }

    public function findValid(string $selector): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, user_id, validator_hash FROM remember_tokens WHERE selector = :selector AND expires_at > UTC_TIMESTAMP()',
            [':selector' => $selector]
        );
    }

    public function deleteBySelector(string $selector): void
    {
        $this->db->execute('DELETE FROM remember_tokens WHERE selector = :selector', [':selector' => $selector]);
    }

    public function deleteForUser(int $userId): void
    {
        $this->db->execute('DELETE FROM remember_tokens WHERE user_id = :user_id', [':user_id' => $userId]);
    }

    public function deleteExpired(): void
    {
        $this->db->execute('DELETE FROM remember_tokens WHERE expires_at <= UTC_TIMESTAMP()');
    }
}