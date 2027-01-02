<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Model\User;
use App\Service\AuthService;

abstract class MemberController extends BaseController
{
    public function __construct(protected AuthService $auth)
    {
    }

    protected function member(Request $request): User
    {
        $user = $this->auth->requireUser();
        if ($request->method() !== 'GET') {
            $this->auth->verifyCsrf($request);
        }

        return $user;
    }
}