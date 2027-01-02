<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Model\User;
use App\Service\AuthService;
use PDOException;

abstract class AdminController extends BaseController
{
    protected const MYSQL_DUPLICATE_KEY = 1062;
    protected const MYSQL_ROW_IS_REFERENCED = 1451;

    public function __construct(protected AuthService $auth)
    {
    }

    protected function guard(Request $request, string ...$roles): User
    {
        $user = $this->auth->requireRole(...$roles);
        if ($request->method() !== 'GET') {
            $this->auth->verifyCsrf($request);
            $this->logAction($user, $request);
        }

        return $user;
    }

    private function logAction(User $user, Request $request): void
    {
        error_log('Admin action: ' . json_encode([
            'user_id' => $user->getId(),
            'username' => $user->getUsername(),
            'role' => $user->getRole(),
            'action' => $request->method() . ' ' . $request->path(),
            'ip' => $request->clientIp(),
        ], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
    }

    protected function adminOnly(Request $request): User
    {
        return $this->guard($request, User::ROLE_ADMIN);
    }

    protected function stewardOrAdmin(Request $request): User
    {
        return $this->guard($request, User::ROLE_STEWARD, User::ROLE_ADMIN);
    }

    protected function mysqlError(PDOException $e): int
    {
        return (int) ($e->errorInfo[1] ?? 0);
    }
}
