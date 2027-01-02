<?php

declare(strict_types=1);

namespace App\Service;

use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;

class MqttRaceControl implements RaceControl
{
    private const START_TOPIC = 'control/race/start';
    private const STOP_TOPIC = 'control/race/stop';
    private const TIMEOUT_SECONDS = 5;

    public function __construct(
        private string $host,
        private int $port,
        private string $username,
        private string $password
    ) {
    }

    public function start(array $race): void
    {
        $this->publish(self::START_TOPIC, $race);
    }

    public function stop(int $raceId): void
    {
        $this->publish(self::STOP_TOPIC, ['race_id' => $raceId]);
    }

    private function publish(string $topic, array $payload): void
    {
        $settings = (new ConnectionSettings())
            ->setUsername($this->username)
            ->setPassword($this->password)
            ->setConnectTimeout(self::TIMEOUT_SECONDS)
            ->setSocketTimeout(self::TIMEOUT_SECONDS);

        $client = new MqttClient($this->host, $this->port, 'apexlive-api-' . bin2hex(random_bytes(6)));
        $client->connect($settings, true);
        $client->publish(
            $topic,
            json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            MqttClient::QOS_AT_LEAST_ONCE
        );
        $client->loop(true, true, self::TIMEOUT_SECONDS);
        $client->disconnect();
    }
}
