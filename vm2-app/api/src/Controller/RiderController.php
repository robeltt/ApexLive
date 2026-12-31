<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\NotFoundException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Gateway\RiderGateway;

class RiderController extends BaseController
{
    public function __construct(private RiderGateway $riders)
    {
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

        $riders = $this->riders->search(
            $filters['team'] !== null && $filters['team'] !== '' ? (int) $filters['team'] : null,
            $filters['nationality'] ?: null,
            $filters['q'] ?: null,
            true
        );

        return $this->ok($riders);
    }

    public function show(Request $request): Response
    {
        $rider = $this->riders->findById($this->idParam($request));
        if ($rider === null) {
            throw new NotFoundException('Rider not found.');
        }

        return $this->ok($rider);
    }
}