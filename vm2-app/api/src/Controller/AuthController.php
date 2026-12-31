<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Service\AuthService;

class AuthController extends BaseController
{
    public function __construct(private AuthService $auth)
    {
    }

    public function me(Request $request): Response
    {
        $user = $this->auth->currentUser();

        return $this->ok(['user' => $user, 'csrf' => $this->auth->csrfToken()]);
    }

    public function register(Request $request): Response
    {
        $this->auth->verifyCsrf($request);
        $user = $this->auth->register($request->all());

        return $this->ok(['user' => $user, 'csrf' => $this->auth->csrfToken()], 201);
    }

    public function login(Request $request): Response
    {
        $this->auth->verifyCsrf($request);
        $user = $this->auth->login($request->all(), $request->clientIp());

        return $this->ok(['user' => $user, 'csrf' => $this->auth->csrfToken()]);
    }

    public function logout(Request $request): Response
    {
        $this->auth->verifyCsrf($request);
        $this->auth->logout();

        return Response::noContent();
    }

    public function captcha(Request $request): Response
    {
        return $this->ok(['provider' => 'turnstile', 'site_key' => $this->auth->captchaSiteKey()]);
    }
}