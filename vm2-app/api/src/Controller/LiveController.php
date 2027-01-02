<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Gateway\RaceGateway;
use App\Service\AuthService;
use App\Service\TrackCatalog;

class LiveController extends MemberController
{
    private const MQTT_PATH = '/mqtt';

    public function __construct(
        AuthService $auth,
        private RaceGateway $races,
        private TrackCatalog $tracks,
        private string $viewerUser,
        private string $viewerPassword
    ) {
        parent::__construct($auth);
    }

    public function show(Request $request): Response
    {
        $this->member($request);

        $race = $this->races->findLive();
        if ($race === null) {
            return $this->ok(['race' => null]);
        }

        return $this->ok([
            'race' => $race,
            'track' => $this->tracks->find($race->getTrack()),
            'riders' => array_map(fn (array $entry): array => [
                'rider_id' => $entry['rider_id'],
                'number' => $entry['number'],
                'rider_name' => $entry['rider_name'],
                'team_name' => $entry['team_name'],
                'team_color' => $entry['team_color'],
                'grid_pos' => $entry['grid_pos'],
            ], $this->races->classification($race->getId())),
            'mqtt' => [
                'path' => self::MQTT_PATH,
                'username' => $this->viewerUser,
                'password' => $this->viewerPassword,
            ],
        ]);
    }
}
