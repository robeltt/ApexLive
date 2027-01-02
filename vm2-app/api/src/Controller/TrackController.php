<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Service\TrackCatalog;

class TrackController extends BaseController
{
    private const CACHE_SECONDS = 300;

    public function __construct(private TrackCatalog $tracks)
    {
    }

    public function index(Request $request): Response
    {
        return $this->cached($request, $this->ok($this->tracks->all()), self::CACHE_SECONDS);
    }
}
