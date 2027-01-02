<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Service\RaceService;

class InternalRaceController extends BaseController
{
    public function __construct(private RaceService $raceService, private string $secret)
    {
    }

    public function finalize(Request $request): Response
    {
        $this->requireSecret($request);

        return $this->ok($this->raceService->finalize($this->idParam($request)));
    }

    private function requireSecret(Request $request): void
    {
        $given = $request->header('X-Internal-Secret') ?? '';
        if ($this->secret === '' || !hash_equals($this->secret, $given)) {
            throw new HttpException(403, 'This address is only for internal services.');
        }
    }
}
