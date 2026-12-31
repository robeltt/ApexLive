<?php

declare(strict_types=1);

use App\Controller\HealthController;
use App\Controller\RiderController;
use App\Controller\TeamController;
use App\Core\Container;
use App\Db\DatabaseAdapterFactory;
use App\Gateway\RiderGateway;
use App\Gateway\TeamGateway;

$container = new Container();

$container->set('db.read', fn () => DatabaseAdapterFactory::create(DatabaseAdapterFactory::READ));
$container->set('db.write', fn () => DatabaseAdapterFactory::create(DatabaseAdapterFactory::WRITE));

$container->set(TeamGateway::class, fn (Container $c) => new TeamGateway($c->get('db.read')));
$container->set(RiderGateway::class, fn (Container $c) => new RiderGateway($c->get('db.read')));

$container->set(HealthController::class, fn (Container $c) => new HealthController($c));
$container->set(TeamController::class, fn (Container $c) => new TeamController($c->get(TeamGateway::class)));
$container->set(RiderController::class, fn (Container $c) => new RiderController($c->get(RiderGateway::class)));

return $container;