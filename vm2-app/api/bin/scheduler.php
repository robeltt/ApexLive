<?php

declare(strict_types=1);

use App\Service\RaceScheduler;

require __DIR__ . '/../vendor/autoload.php';

if (PHP_SAPI !== 'cli') {
    exit(1);
}

const CHECK_SECONDS = 3;

$log = function (string $message): void {
    echo gmdate('Y-m-d H:i:s') . ' UTC  ' . $message . PHP_EOL;
};

try {
    $container = require __DIR__ . '/../config/container.php';
    $scheduler = $container->get(RaceScheduler::class);
    $log('The scheduler is running.');

    while (true) {
        foreach ($scheduler->run() as $message) {
            $log($message);
        }
        sleep(CHECK_SECONDS);
    }
} catch (Throwable $e) {
    $log('The scheduler stopped and will restart: ' . $e->getMessage());
    exit(1);
}
