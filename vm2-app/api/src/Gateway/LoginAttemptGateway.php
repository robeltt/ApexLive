<?php

declare(strict_types=1);

namespace App\Gateway;

use App\Db\DatabaseAdapter;

class LoginAttemptGateway
{
    public function __construct(private DatabaseAdapter $db)
    {
    }

    public function record(string $username, string $ip, bool $success): void
    {
        $this->db->execute(
            'INSERT INTO login_attempts (username, ip, success, attempted_at) VALUES (:username, :ip, :success, UTC_TIMESTAMP())',
            [':username' => $username, ':ip' => $ip, ':success' => $success]
        );
    }

    public function recentFailures(string $username, string $ip, int $minutes): int
    {
        $row = $this->db->fetchOne(
            'SELECT COUNT(*) AS failures
             FROM login_attempts
             WHERE success = FALSE
               AND attempted_at > UTC_TIMESTAMP() - INTERVAL :minutes MINUTE
               AND (username = :username OR ip = :ip)
               AND attempted_at > COALESCE(
                   (SELECT MAX(s.attempted_at) FROM login_attempts s WHERE s.success = TRUE AND s.username = :last_username),
                   \'1970-01-01\'
               )',
            [':minutes' => $minutes, ':username' => $username, ':ip' => $ip, ':last_username' => $username]
        );

        return (int) ($row['failures'] ?? 0);
    }

    public function activityByUsername(int $hours): array
    {
        $rows = $this->db->fetchAll(
            'SELECT username,
                    DATE_FORMAT(MAX(CASE WHEN success = TRUE THEN attempted_at END), \'%Y-%m-%dT%H:%i:%sZ\') AS last_login,
                    SUM(success = FALSE AND attempted_at > UTC_TIMESTAMP() - INTERVAL :hours HOUR) AS failed_recent
             FROM login_attempts
             GROUP BY username',
            [':hours' => $hours]
        );

        $activity = [];
        foreach ($rows as $row) {
            $activity[$row['username']] = [
                'last_login' => $row['last_login'],
                'failed_logins' => (int) $row['failed_recent'],
            ];
        }

        return $activity;
    }
}
