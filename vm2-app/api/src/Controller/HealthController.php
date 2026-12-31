<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Container;
use App\Core\Request;
use App\Core\Response;
use Throwable;

class HealthController extends BaseController
{
    public function __construct(private Container $container)
    {
    }

    public function check(Request $request): Response
    {
        $database = 'down';
        try {
            $this->container->get('db.read')->fetchOne('SELECT 1');
            $database = 'up';
        } catch (Throwable $e) {
            error_log('Health check database error: ' . $e->getMessage());
        }

        $mqtt = 'down';
        $socket = @fsockopen((string) getenv('MQTT_HOST'), (int) getenv('MQTT_PORT'), $errno, $errstr, 3);
        if ($socket !== false) {
            fclose($socket);
            $mqtt = 'up';
        }

        $healthy = $database === 'up' && $mqtt === 'up';

        return Response::json([
            'status' => $healthy ? 'ok' : 'degraded',
            'php' => PHP_VERSION,
            'database' => $database,
            'mqtt' => $mqtt,
            'time' => gmdate('c'),
        ], $healthy ? 200 : 503);
    }
}