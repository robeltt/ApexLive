<?php

declare(strict_types=1);

namespace App\Gateway;

use App\Model\User;

class UserGateway extends TableDataGateway
{
    protected function getSelectStatement(): string
    {
        return 'SELECT id, username, email, password_hash, role, is_active, created_at FROM users';
    }

    protected function getPrimaryKeyName(): string
    {
        return 'id';
    }

    protected function getDefaultOrder(): string
    {
        return 'username';
    }

    protected function createModel(array $row): User
    {
        return User::fromRow($row);
    }

    public function findByUsername(string $username): ?User
    {
        $rows = $this->findBy('username = :username', [':username' => $username]);

        return $rows[0] ?? null;
    }

    public function usernameExists(string $username): bool
    {
        return $this->db->fetchOne('SELECT 1 FROM users WHERE username = :username', [':username' => $username]) !== null;
    }

    public function emailExists(string $email): bool
    {
        return $this->db->fetchOne('SELECT 1 FROM users WHERE email = :email', [':email' => $email]) !== null;
    }

    public function insert(string $username, string $email, string $passwordHash, string $role = User::ROLE_USER): int
    {
        $this->db->execute(
            'INSERT INTO users (username, email, password_hash, role) VALUES (:username, :email, :password_hash, :role)',
            [':username' => $username, ':email' => $email, ':password_hash' => $passwordHash, ':role' => $role]
        );

        return (int) $this->db->lastInsertId();
    }

    public function updatePasswordHash(int $id, string $passwordHash): void
    {
        $this->db->execute(
            'UPDATE users SET password_hash = :password_hash WHERE id = :id',
            [':password_hash' => $passwordHash, ':id' => $id]
        );
    }

    public function updateEmail(int $id, string $email): void
    {
        $this->db->execute('UPDATE users SET email = :email WHERE id = :id', [':email' => $email, ':id' => $id]);
    }

    public function updateRole(int $id, string $role): void
    {
        $this->db->execute('UPDATE users SET role = :role WHERE id = :id', [':role' => $role, ':id' => $id]);
    }

    public function updateActive(int $id, bool $active): void
    {
        $this->db->execute('UPDATE users SET is_active = :is_active WHERE id = :id', [':is_active' => $active, ':id' => $id]);
    }

    public function delete(int $id): void
    {
        $this->db->execute('DELETE FROM users WHERE id = :id', [':id' => $id]);
    }

    public function search(?string $text, ?string $role): array
    {
        $conditions = ['1 = 1'];
        $params = [];

        if ($text !== null) {
            $conditions[] = '(username LIKE :text_username OR email LIKE :text_email)';
            $params[':text_username'] = '%' . $text . '%';
            $params[':text_email'] = '%' . $text . '%';
        }
        if ($role !== null) {
            $conditions[] = 'role = :role';
            $params[':role'] = $role;
        }

        return $this->findBy(implode(' AND ', $conditions), $params);
    }
}
