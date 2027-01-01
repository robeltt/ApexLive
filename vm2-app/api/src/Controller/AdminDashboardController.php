<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Gateway\StatsGateway;
use App\Service\AuthService;

class AdminDashboardController extends AdminController
{
    private const RECENT_FAILURES = 10;
    private const FAILURE_WINDOW_HOURS = 24;

    public function __construct(AuthService $auth, private StatsGateway $stats)
    {
        parent::__construct($auth);
    }

    public function stats(Request $request): Response
    {
        $this->adminOnly($request);

        return $this->ok([
            'counters' => $this->stats->counters(),
            'next_race' => $this->stats->nextRace(),
            'live_race' => $this->stats->liveRace(),
            'last_winner' => $this->stats->lastWinner(),
            'failed_logins' => [
                'last_24h' => $this->stats->failedLoginsSince(self::FAILURE_WINDOW_HOURS),
                'recent' => $this->stats->recentFailedLogins(self::RECENT_FAILURES),
            ],
        ]);
    }
}