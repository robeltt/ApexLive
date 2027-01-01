<?php

declare(strict_types=1);

use App\Controller\AdminDashboardController;
use App\Controller\AdminRaceController;
use App\Controller\AdminRiderController;
use App\Controller\AdminTeamController;
use App\Controller\AdminUserController;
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

    $router->get('/api/admin/stats', [AdminDashboardController::class, 'stats']);

    $router->post('/api/admin/teams', [AdminTeamController::class, 'create']);
    $router->put('/api/admin/teams/{id}', [AdminTeamController::class, 'update']);
    $router->delete('/api/admin/teams/{id}', [AdminTeamController::class, 'delete']);

    $router->get('/api/admin/riders', [AdminRiderController::class, 'index']);
    $router->post('/api/admin/riders', [AdminRiderController::class, 'create']);
    $router->put('/api/admin/riders/{id}', [AdminRiderController::class, 'update']);
    $router->delete('/api/admin/riders/{id}', [AdminRiderController::class, 'delete']);
    $router->post('/api/admin/riders/{id}/photo', [AdminRiderController::class, 'uploadPhoto']);
    $router->delete('/api/admin/riders/{id}/photo', [AdminRiderController::class, 'deletePhoto']);

    $router->get('/api/admin/races', [AdminRaceController::class, 'index']);
    $router->post('/api/admin/races', [AdminRaceController::class, 'create']);
    $router->get('/api/admin/races/{id}', [AdminRaceController::class, 'show']);
    $router->put('/api/admin/races/{id}', [AdminRaceController::class, 'update']);
    $router->delete('/api/admin/races/{id}', [AdminRaceController::class, 'delete']);
    $router->put('/api/admin/races/{id}/entries', [AdminRaceController::class, 'saveEntries']);
    $router->get('/api/admin/races/{id}/results.csv', [AdminRaceController::class, 'exportResults']);

    $router->get('/api/admin/users', [AdminUserController::class, 'index']);
    $router->patch('/api/admin/users/{id}', [AdminUserController::class, 'update']);
    $router->delete('/api/admin/users/{id}', [AdminUserController::class, 'delete']);
};