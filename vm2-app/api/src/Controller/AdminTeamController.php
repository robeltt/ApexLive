<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\HttpException;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Gateway\TeamGateway;
use App\Model\Team;
use App\Service\AuthService;
use App\Service\RiderCatalog;
use App\Service\StandingsService;
use PDOException;
use Throwable;

class AdminTeamController extends AdminController
{
    public function __construct(
        AuthService $auth,
        private TeamGateway $teams,
        private StandingsService $standings,
        private RiderCatalog $catalog
    ) {
        parent::__construct($auth);
    }

    public function create(Request $request): Response
    {
        $this->adminOnly($request);
        $team = $this->validated($request->all());

        try {
            $id = $this->teams->insert($team['name'], $team['maker'], $team['color']);
        } catch (PDOException $e) {
            throw $this->translate($e);
        }

        return $this->ok($this->teams->findById($id), 201);
    }

    public function update(Request $request): Response
    {
        $this->adminOnly($request);
        $id = $this->existingId($request);
        $team = $this->validated($request->all());

        try {
            $this->teams->update($id, $team['name'], $team['maker'], $team['color']);
        } catch (PDOException $e) {
            throw $this->translate($e);
        }

        $this->standings->clear();
        $this->catalog->clear();

        return $this->ok($this->teams->findById($id));
    }

    public function delete(Request $request): Response
    {
        $this->adminOnly($request);
        $id = $this->existingId($request);

        $riders = $this->teams->riderCount($id);
        if ($riders > 0) {
            throw new HttpException(409, "This team still has $riders rider(s). Move or delete them first.");
        }

        try {
            $this->teams->delete($id);
        } catch (PDOException $e) {
            throw $this->translate($e);
        }

        return Response::noContent();
    }

    private function existingId(Request $request): int
    {
        $id = $this->idParam($request);
        if (!$this->teams->findById($id) instanceof Team) {
            throw new NotFoundException('Team not found.');
        }

        return $id;
    }

    private function validated(array $input): array
    {
        $team = [
            'name' => trim((string) ($input['name'] ?? '')),
            'maker' => trim((string) ($input['maker'] ?? '')),
            'color' => strtoupper(trim((string) ($input['color'] ?? ''))),
        ];

        (new Validator($team))
            ->required('name')->length('name', 2, 60)
            ->required('maker')->length('maker', 2, 40)
            ->required('color')->pattern('color', Validator::HEX_COLOR, 'Must be a colour like #E10600.')
            ->validate();

        return $team;
    }

    private function translate(PDOException $e): Throwable
    {
        return match ($this->mysqlError($e)) {
            self::MYSQL_DUPLICATE_KEY => new HttpException(409, 'A team with this name already exists.', ['name' => 'This name is already taken.']),
            self::MYSQL_ROW_IS_REFERENCED => new HttpException(409, 'This team is still used by riders.'),
            default => $e,
        };
    }
}
