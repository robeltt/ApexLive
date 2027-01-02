<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\NotFoundException;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Core\Validator;
use App\Gateway\RiderGateway;
use App\Gateway\RiderStatsGateway;
use App\Model\Rider;
use App\Service\RiderCatalog;

class RiderController extends BaseController
{
    private const PERSONAL_BEST_ROWS = 15;

    public function __construct(
        private RiderGateway $riders,
        private RiderStatsGateway $stats,
        private RiderCatalog $catalog
    ) {
    }

    public function index(Request $request): Response
    {
        $filters = [
            'team' => $request->query('team'),
            'nationality' => $request->query('nationality'),
            'q' => $request->query('q'),
        ];

        (new Validator($filters))
            ->integer('team', 1, PHP_INT_MAX)
            ->pattern('nationality', Validator::COUNTRY_CODE, 'Must be a 2-letter country code like IT.')
            ->length('q', 1, 40)
            ->validate();

        $riders = $this->catalog->search(
            $filters['team'] !== null && $filters['team'] !== '' ? (int) $filters['team'] : null,
            $filters['nationality'] ?: null,
            $filters['q'] ?: null
        );

        return $this->cached($request, $this->ok($riders));
    }

    public function show(Request $request): Response
    {
        return $this->cached($request, $this->ok($this->existingRider($request)));
    }

    public function profile(Request $request): Response
    {
        $rider = $this->existingRider($request);
        $id = $rider->getId();

        return $this->cached($request, $this->ok([
            'rider' => $rider,
            'stats' => $this->stats->summary($id),
            'results' => $this->stats->results($id),
            'personal_bests' => $this->stats->personalBests($id, self::PERSONAL_BEST_ROWS),
        ]));
    }

    public function laps(Request $request): Response
    {
        $rider = $this->existingRider($request);

        $raceId = filter_var($request->query('race'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($raceId === false) {
            throw new ValidationException(['race' => 'Choose a race.']);
        }

        return $this->cached($request, $this->ok($this->stats->lapReport($raceId, $rider->getId())));
    }

    private function existingRider(Request $request): Rider
    {
        $rider = $this->riders->findById($this->idParam($request));
        if (!$rider instanceof Rider) {
            throw new NotFoundException('Rider not found.');
        }

        return $rider;
    }
}
