<?php

declare(strict_types=1);

use App\Controller\AuthController;
use App\Controller\HealthController;
use App\Controller\RiderController;
use App\Controller\TeamController;
use App\Core\Router;

return function (Router $router): void {
    $router->get('/api/health', [HealthController::class, 'check']);

    $router->get('/api/auth/me', [AuthController::class, 'me']);
    $router->get('/api/auth/captcha', [AuthController::class, 'captcha']);
    $router->post('/api/auth/register', [AuthController::class, 'register']);
    $router->post('/api/auth/login', [AuthController::class, 'login']);
    $router->post('/api/auth/logout', [AuthController::class, 'logout']);

    $router->get('/api/teams', [TeamController::class, 'index']);
    $router->get('/api/teams/{id}', [TeamController::class, 'show']);

    $router->get('/api/riders', [RiderController::class, 'index']);
    $router->get('/api/riders/{id}', [RiderController::class, 'show']);
};