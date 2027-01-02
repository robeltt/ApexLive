<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\HttpException;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Core\Validator;
use App\Gateway\RiderGateway;
use App\Gateway\TeamGateway;
use App\Model\Rider;
use App\Model\Team;
use App\Service\AuthService;
use App\Service\RiderCatalog;
use App\Service\RiderPhotoService;
use App\Service\StandingsService;
use PDOException;
use Throwable;

class AdminRiderController extends AdminController
{
    public function __construct(
        AuthService $auth,
        private RiderGateway $riders,
        private TeamGateway $teams,
        private RiderPhotoService $photos,
        private StandingsService $standings,
        private RiderCatalog $catalog
    ) {
        parent::__construct($auth);
    }

    public function index(Request $request): Response
    {
        $this->adminOnly($request);

        return $this->ok($this->riders->findAll());
    }

    public function create(Request $request): Response
    {
        $this->adminOnly($request);
        $rider = $this->validated($request->all());

        try {
            $id = $this->riders->insert($rider);
        } catch (PDOException $e) {
            throw $this->translate($e);
        }

        $this->standings->clear();
        $this->catalog->clear();

        return $this->ok($this->riders->findById($id), 201);
    }

    public function update(Request $request): Response
    {
        $this->adminOnly($request);
        $id = $this->existingId($request);
        $rider = $this->validated($request->all());

        try {
            $this->riders->update($id, $rider);
        } catch (PDOException $e) {
            throw $this->translate($e);
        }

        $this->standings->clear();
        $this->catalog->clear();

        return $this->ok($this->riders->findById($id));
    }

    public function uploadPhoto(Request $request): Response
    {
        $this->adminOnly($request);
        $rider = $this->existingRider($request);

        $path = $this->photos->store($request->file('photo'), $request->contentLength());
        $this->riders->updatePhoto($rider->getId(), $path);
        $this->catalog->clear();
        $this->photos->remove($rider->getPhotoPath());

        return $this->ok($this->riders->findById($rider->getId()));
    }

    public function deletePhoto(Request $request): Response
    {
        $this->adminOnly($request);
        $rider = $this->existingRider($request);

        $this->riders->updatePhoto($rider->getId(), null);
        $this->catalog->clear();
        $this->photos->remove($rider->getPhotoPath());

        return $this->ok($this->riders->findById($rider->getId()));
    }

    public function delete(Request $request): Response
    {
        $this->adminOnly($request);
        $rider = $this->existingRider($request);
        $id = $rider->getId();

        if ($this->riders->entryCount($id) > 0) {
            throw new HttpException(409, 'This rider has race history and cannot be deleted. Deactivate them instead.', ['action' => 'deactivate']);
        }

        try {
            $this->riders->delete($id);
        } catch (PDOException $e) {
            throw $this->translate($e);
        }
        $this->photos->remove($rider->getPhotoPath());
        $this->standings->clear();
        $this->catalog->clear();

        return Response::noContent();
    }

    private function existingId(Request $request): int
    {
        return $this->existingRider($request)->getId();
    }

    private function existingRider(Request $request): Rider
    {
        $rider = $this->riders->findById($this->idParam($request));
        if (!$rider instanceof Rider) {
            throw new NotFoundException('Rider not found.');
        }

        return $rider;
    }

    private function validated(array $input): array
    {
        $rider = [
            'number' => $input['number'] ?? null,
            'first_name' => trim((string) ($input['first_name'] ?? '')),
            'last_name' => trim((string) ($input['last_name'] ?? '')),
            'team_id' => $input['team_id'] ?? null,
            'nationality' => strtoupper(trim((string) ($input['nationality'] ?? ''))),
            'birth_date' => trim((string) ($input['birth_date'] ?? '')),
            'base_pace' => $input['base_pace'] ?? null,
            'is_active' => $input['is_active'] ?? true,
        ];

        $validator = (new Validator($rider))
            ->required('number')->integer('number', 1, 99)
            ->required('first_name')->pattern('first_name', Validator::PERSON_NAME, 'Use letters, spaces, apostrophes or hyphens.')
            ->required('last_name')->pattern('last_name', Validator::PERSON_NAME, 'Use letters, spaces, apostrophes or hyphens.')
            ->required('team_id')->integer('team_id', 1, PHP_INT_MAX)
            ->required('nationality')->pattern('nationality', Validator::COUNTRY_CODE, 'Must be a 2-letter country code like IT.')
            ->date('birth_date')
            ->required('base_pace')->number('base_pace', 95, 110)
            ->boolean('is_active');

        $errors = $validator->errors();
        if (!isset($errors['team_id']) && !$this->teams->findById((int) $rider['team_id']) instanceof Team) {
            $errors['team_id'] = 'This team does not exist.';
        }
        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        $rider['number'] = (int) $rider['number'];
        $rider['team_id'] = (int) $rider['team_id'];
        $rider['birth_date'] = $rider['birth_date'] !== '' ? $rider['birth_date'] : null;
        $rider['base_pace'] = round((float) $rider['base_pace'], 3);
        $rider['is_active'] = filter_var($rider['is_active'], FILTER_VALIDATE_BOOLEAN);

        return $rider;
    }

    private function translate(PDOException $e): Throwable
    {
        return match ($this->mysqlError($e)) {
            self::MYSQL_DUPLICATE_KEY => new HttpException(409, 'Another rider already uses this number.', ['number' => 'This number is already taken.']),
            self::MYSQL_ROW_IS_REFERENCED => new HttpException(409, 'This rider has race history and cannot be deleted. Deactivate them instead.', ['action' => 'deactivate']),
            default => $e,
        };
    }
}
