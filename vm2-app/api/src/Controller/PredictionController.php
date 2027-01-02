<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Gateway\PredictionGateway;
use App\Service\AuthService;
use App\Service\PredictionService;

class PredictionController extends MemberController
{
    public function __construct(
        AuthService $auth,
        private PredictionGateway $predictions,
        private PredictionService $service
    ) {
        parent::__construct($auth);
    }

    public function index(Request $request): Response
    {
        $user = $this->member($request);

        return $this->ok($this->predictions->findByUser($user->getId()));
    }

    public function save(Request $request): Response
    {
        $user = $this->member($request);

        return $this->ok($this->service->save($user->getId(), $this->idParam($request), $request->all()));
    }
}
