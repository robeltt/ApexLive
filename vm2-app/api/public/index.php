<?php

declare(strict_types=1);

use App\Core\ErrorHandler;
use App\Core\Request;
use App\Core\Router;

require __DIR__ . '/../vendor/autoload.php';

ErrorHandler::register();

$container = require __DIR__ . '/../config/container.php';
$router = new Router($container);
(require __DIR__ . '/../config/routes.php')($router);

try {
    $response = $router->dispatch(Request::fromGlobals());
} catch (Throwable $e) {
    $response = ErrorHandler::toResponse($e);
}

$response->send();