<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\NotFoundException;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Gateway\FavouriteGateway;
use App\Gateway\RiderGateway;
use App\Model\Rider;
use App\Service\AuthService;

class FavouriteController extends MemberController
{
    public function __construct(AuthService $auth, private FavouriteGateway $favourites, private RiderGateway $riders)
    {
        parent::__construct($auth);
    }

    public function index(Request $request): Response
    {
        $user = $this->member($request);

        return $this->ok($this->favourites->riderIds($user->getId()));
    }

    public function add(Request $request): Response
    {
        $user = $this->member($request);

        $riderId = filter_var($request->input('rider_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($riderId === false) {
            throw new ValidationException(['rider_id' => 'Choose a rider.']);
        }
        $this->activeRider($riderId);

        $this->favourites->add($user->getId(), $riderId);

        return $this->ok($this->favourites->riderIds($user->getId()), 201);
    }

    public function remove(Request $request): Response
    {
        $user = $this->member($request);

        $this->favourites->remove($user->getId(), $this->idParam($request, 'rider_id'));

        return Response::noContent();
    }

    private function activeRider(int $id): Rider
    {
        $rider = $this->riders->findById($id);
        if (!$rider instanceof Rider || !$rider->isActive()) {
            throw new NotFoundException('Rider not found.');
        }

        return $rider;
    }
}