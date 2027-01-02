<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Service\AccountService;
use App\Service\AuthService;

class AccountController extends MemberController
{
    public function __construct(AuthService $auth, private AccountService $account)
    {
        parent::__construct($auth);
    }

    public function changeEmail(Request $request): Response
    {
        $user = $this->member($request);

        return $this->ok(['user' => $this->account->changeEmail($user, $request->all(), $request->clientIp())]);
    }

    public function changePassword(Request $request): Response
    {
        $user = $this->member($request);
        $updated = $this->account->changePassword($user, $request->all(), $request->clientIp());

        return $this->ok(['user' => $updated, 'csrf' => $this->auth->csrfToken()]);
    }
}
