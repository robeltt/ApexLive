<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Service\StandingsService;

class StandingsController extends BaseController
{
    public function __construct(private StandingsService $standings)
    {
    }

    public function riders(Request $request): Response
    {
        return $this->cached($request, $this->ok($this->standings->riders()));
    }

    public function predictors(Request $request): Response
    {
        return $this->cached($request, $this->ok($this->standings->predictors()));
    }
}
