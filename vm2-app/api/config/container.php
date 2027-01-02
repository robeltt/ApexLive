<?php

declare(strict_types=1);

use App\Controller\AccountController;
use App\Controller\AdminDashboardController;
use App\Controller\AdminRaceController;
use App\Controller\AdminRiderController;
use App\Controller\AdminTeamController;
use App\Controller\AdminUserController;
use App\Controller\AuthController;
use App\Controller\FavouriteController;
use App\Controller\HealthController;
use App\Controller\InternalRaceController;
use App\Controller\LiveController;
use App\Controller\PredictionController;
use App\Controller\RaceController;
use App\Controller\RiderController;
use App\Controller\StandingsController;
use App\Controller\TeamController;
use App\Controller\TrackController;
use App\Core\Cache;
use App\Core\Container;
use App\Core\Session;
use App\Db\DatabaseAdapterFactory;
use App\Gateway\FavouriteGateway;
use App\Gateway\LoginAttemptGateway;
use App\Gateway\PredictionGateway;
use App\Gateway\RaceGateway;
use App\Gateway\RememberTokenGateway;
use App\Gateway\RiderGateway;
use App\Gateway\RiderStatsGateway;
use App\Gateway\StandingsGateway;
use App\Gateway\StatsGateway;
use App\Gateway\TeamGateway;
use App\Gateway\UserGateway;
use App\Service\AccountService;
use App\Service\AuthService;
use App\Service\CaptchaVerifier;
use App\Service\MqttRaceControl;
use App\Service\PredictionService;
use App\Service\RaceControl;
use App\Service\RaceScheduler;
use App\Service\RaceService;
use App\Service\RiderCatalog;
use App\Service\RiderPhotoService;
use App\Service\ScoringService;
use App\Service\StandingsService;
use App\Service\TrackCatalog;
use App\Service\TurnstileVerifier;

$container = new Container();

$container->set('db.read', fn () => DatabaseAdapterFactory::create(DatabaseAdapterFactory::READ));
$container->set('db.write', fn () => DatabaseAdapterFactory::create(DatabaseAdapterFactory::WRITE));

$container->set(Session::class, fn () => new Session(filter_var(getenv('COOKIE_SECURE'), FILTER_VALIDATE_BOOLEAN)));

$container->set(CaptchaVerifier::class, fn () => new TurnstileVerifier(
    (string) getenv('TURNSTILE_SITE_KEY'),
    (string) getenv('TURNSTILE_SECRET_KEY')
));

$container->set(RiderPhotoService::class, fn () => new RiderPhotoService('/var/www/uploads/riders', '/uploads/riders'));

$container->set(TeamGateway::class, fn (Container $c) => new TeamGateway($c->get('db.read')));
$container->set(RiderGateway::class, fn (Container $c) => new RiderGateway($c->get('db.read')));
$container->set(RaceGateway::class, fn (Container $c) => new RaceGateway($c->get('db.read')));
$container->set('admin.teams', fn (Container $c) => new TeamGateway($c->get('db.write')));
$container->set('admin.riders', fn (Container $c) => new RiderGateway($c->get('db.write')));
$container->set('admin.races', fn (Container $c) => new RaceGateway($c->get('db.write')));
$container->set(UserGateway::class, fn (Container $c) => new UserGateway($c->get('db.write')));
$container->set(RememberTokenGateway::class, fn (Container $c) => new RememberTokenGateway($c->get('db.write')));
$container->set(StatsGateway::class, fn (Container $c) => new StatsGateway($c->get('db.read')));
$container->set(RiderStatsGateway::class, fn (Container $c) => new RiderStatsGateway($c->get('db.read')));
$container->set(StandingsGateway::class, fn (Container $c) => new StandingsGateway($c->get('db.read')));
$container->set(LoginAttemptGateway::class, fn (Container $c) => new LoginAttemptGateway($c->get('db.write')));
$container->set(FavouriteGateway::class, fn (Container $c) => new FavouriteGateway($c->get('db.write')));
$container->set(PredictionGateway::class, fn (Container $c) => new PredictionGateway($c->get('db.write')));
$container->set(PredictionService::class, fn (Container $c) => new PredictionService(
    $c->get('db.write'),
    $c->get(PredictionGateway::class)
));

$container->set(RaceControl::class, fn () => new MqttRaceControl(
    (string) getenv('MQTT_HOST'),
    (int) getenv('MQTT_PORT'),
    (string) getenv('MQTT_API_USER'),
    (string) getenv('MQTT_API_PASSWORD')
));
$container->set(RaceService::class, fn (Container $c) => new RaceService(
    $c->get('db.write'),
    $c->get('admin.races'),
    $c->get(RaceControl::class),
    $c->get(PredictionGateway::class),
    $c->get(ScoringService::class),
    $c->get(StandingsService::class)
));
$container->set(RaceScheduler::class, fn (Container $c) => new RaceScheduler(
    $c->get('admin.races'),
    $c->get(RaceService::class)
));
$container->set(ScoringService::class, fn () => new ScoringService());
$container->set(InternalRaceController::class, fn (Container $c) => new InternalRaceController(
    $c->get(RaceService::class),
    (string) getenv('INTERNAL_SECRET')
));

$container->set(Cache::class, fn () => new Cache());
$container->set(StandingsService::class, fn (Container $c) => new StandingsService(
    $c->get(StandingsGateway::class),
    $c->get(Cache::class)
));

$container->set(RiderCatalog::class, fn (Container $c) => new RiderCatalog(
    $c->get(RiderGateway::class),
    $c->get(Cache::class)
));

$container->set(AuthService::class, fn (Container $c) => new AuthService(
    $c->get(UserGateway::class),
    $c->get(RememberTokenGateway::class),
    $c->get(LoginAttemptGateway::class),
    $c->get(Session::class),
    $c->get(CaptchaVerifier::class)
));

$container->set(AccountService::class, fn (Container $c) => new AccountService(
    $c->get(UserGateway::class),
    $c->get(LoginAttemptGateway::class),
    $c->get(AuthService::class)
));

$container->set(HealthController::class, fn (Container $c) => new HealthController($c));
$container->set(TeamController::class, fn (Container $c) => new TeamController($c->get(TeamGateway::class)));
$container->set(RiderController::class, fn (Container $c) => new RiderController(
    $c->get(RiderGateway::class),
    $c->get(RiderStatsGateway::class),
    $c->get(RiderCatalog::class)
));
$container->set(AuthController::class, fn (Container $c) => new AuthController($c->get(AuthService::class)));
$container->set(RaceController::class, fn (Container $c) => new RaceController(
    $c->get(RaceGateway::class),
    dirname(__DIR__) . '/templates'
));
$container->set(TrackCatalog::class, fn () => new TrackCatalog(__DIR__ . '/tracks.json'));
$container->set(TrackController::class, fn (Container $c) => new TrackController($c->get(TrackCatalog::class)));
$container->set(LiveController::class, fn (Container $c) => new LiveController(
    $c->get(AuthService::class),
    $c->get(RaceGateway::class),
    $c->get(TrackCatalog::class),
    (string) getenv('MQTT_VIEWER_USER'),
    (string) getenv('MQTT_VIEWER_PASSWORD')
));
$container->set(FavouriteController::class, fn (Container $c) => new FavouriteController(
    $c->get(AuthService::class),
    $c->get(FavouriteGateway::class),
    $c->get(RiderGateway::class)
));
$container->set(PredictionController::class, fn (Container $c) => new PredictionController(
    $c->get(AuthService::class),
    $c->get(PredictionGateway::class),
    $c->get(PredictionService::class)
));
$container->set(StandingsController::class, fn (Container $c) => new StandingsController($c->get(StandingsService::class)));
$container->set(AccountController::class, fn (Container $c) => new AccountController(
    $c->get(AuthService::class),
    $c->get(AccountService::class)
));
$container->set(AdminDashboardController::class, fn (Container $c) => new AdminDashboardController(
    $c->get(AuthService::class),
    $c->get(StatsGateway::class)
));
$container->set(AdminTeamController::class, fn (Container $c) => new AdminTeamController(
    $c->get(AuthService::class),
    $c->get('admin.teams'),
    $c->get(StandingsService::class),
    $c->get(RiderCatalog::class)
));
$container->set(AdminRiderController::class, fn (Container $c) => new AdminRiderController(
    $c->get(AuthService::class),
    $c->get('admin.riders'),
    $c->get('admin.teams'),
    $c->get(RiderPhotoService::class),
    $c->get(StandingsService::class),
    $c->get(RiderCatalog::class)
));
$container->set(AdminRaceController::class, fn (Container $c) => new AdminRaceController(
    $c->get(AuthService::class),
    $c->get('admin.races'),
    $c->get(RaceService::class),
    $c->get(StandingsService::class),
    $c->get(TrackCatalog::class)
));
$container->set(AdminUserController::class, fn (Container $c) => new AdminUserController(
    $c->get(AuthService::class),
    $c->get(UserGateway::class),
    $c->get(RememberTokenGateway::class),
    $c->get(LoginAttemptGateway::class)
));

return $container;