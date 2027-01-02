<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\NotFoundException;
use App\Core\Request;
use App\Core\Response;
use App\Gateway\TeamGateway;

class TeamController extends BaseController
{
    public function __construct(private TeamGateway $teams)
    {
    }

    public function index(Request $request): Response
    {
        return $this->cached($request, $this->ok($this->teams->findAll()));
    }

    public function show(Request $request): Response
    {
        $team = $this->teams->findById($this->idParam($request));
        if ($team === null) {
            throw new NotFoundException('Team not found.');
        }

        return $this->cached($request, $this->ok($team));
    }
}
