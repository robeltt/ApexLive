<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\HttpException;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Core\Validator;
use App\Gateway\RaceGateway;
use App\Model\Race;
use App\Service\AuthService;
use App\Service\RaceService;
use App\Service\StandingsService;
use App\Service\TrackCatalog;
use DateTimeImmutable;
use DateTimeZone;
use Exception;

class AdminRaceController extends AdminController
{
    private const CSV_HEADER = ['Position', 'Number', 'Rider', 'Team', 'Grid', 'Total time (s)', 'Gap (s)', 'Points'];

    public function __construct(
        AuthService $auth,
        private RaceGateway $races,
        private RaceService $raceService,
        private StandingsService $standings,
        private TrackCatalog $tracks
    ) {
        parent::__construct($auth);
    }

    public function index(Request $request): Response
    {
        $this->stewardOrAdmin($request);

        return $this->ok($this->races->findAll());
    }

    public function show(Request $request): Response
    {
        $this->stewardOrAdmin($request);
        $race = $this->existingRace($request);

        return $this->ok(['race' => $race, 'entries' => $this->entries($race)]);
    }

    public function create(Request $request): Response
    {
        $this->stewardOrAdmin($request);
        $race = $this->validated($request->all());

        $id = $this->races->insert($race['name'], $race['track'], $race['laps'], $race['scheduled_at']);

        return $this->ok($this->races->findById($id), 201);
    }

    public function update(Request $request): Response
    {
        $this->stewardOrAdmin($request);
        $race = $this->existingRace($request);
        $this->requireScheduled($race, 'Only scheduled races can be edited.');
        $input = $this->validated($request->all());

        $this->races->update($race->getId(), $input['name'], $input['track'], $input['laps'], $input['scheduled_at']);

        return $this->ok($this->races->findById($race->getId()));
    }

    public function delete(Request $request): Response
    {
        $this->stewardOrAdmin($request);
        $race = $this->existingRace($request);
        if ($race->isLive()) {
            throw new HttpException(409, 'This race is live. Abort it before deleting it.');
        }

        $this->races->delete($race->getId());
        $this->standings->clear();

        return Response::noContent();
    }

    public function saveEntries(Request $request): Response
    {
        $this->stewardOrAdmin($request);
        $race = $this->existingRace($request);
        $this->requireScheduled($race, 'The grid can only be changed before the race starts.');

        $entries = $this->validatedEntries($request->input('entries'));
        $this->races->replaceEntries($race->getId(), $entries);

        $race = $this->races->findById($race->getId());

        return $this->ok(['race' => $race, 'entries' => $this->entries($race)]);
    }

    public function startNow(Request $request): Response
    {
        $this->stewardOrAdmin($request);

        return $this->ok($this->raceService->start($this->idParam($request)));
    }

    public function abort(Request $request): Response
    {
        $this->stewardOrAdmin($request);

        return $this->ok($this->raceService->abort($this->idParam($request)));
    }

    public function reset(Request $request): Response
    {
        $this->stewardOrAdmin($request);

        return $this->ok($this->raceService->reset($this->idParam($request)));
    }

    public function exportResults(Request $request): Response
    {
        $this->stewardOrAdmin($request);
        $race = $this->existingRace($request);
        if (!$race->isFinished()) {
            throw new HttpException(409, 'Results can only be exported after the race has finished.');
        }

        $rows = $this->races->entries($race->getId());
        $winnerTime = isset($rows[0]['total_time']) ? (float) $rows[0]['total_time'] : null;

        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, self::CSV_HEADER, ',', '"', '');
        foreach ($rows as $row) {
            $time = $row['total_time'] !== null ? (float) $row['total_time'] : null;
            fputcsv($stream, [
                $row['final_pos'] ?? 'DNF',
                $row['number'],
                $row['rider_name'],
                $row['team_name'],
                $row['grid_pos'],
                $time !== null ? number_format($time, 3, '.', '') : '',
                $time !== null && $winnerTime !== null ? number_format($time - $winnerTime, 3, '.', '') : '',
                $row['points'],
            ], ',', '"', '');
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        $filename = 'results-race-' . $race->getId() . '-' . $this->slug($race->getName()) . '.csv';

        return (new Response(200, $csv))
            ->withHeader('Content-Type', 'text/csv; charset=utf-8')
            ->withHeader('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    private function existingRace(Request $request): Race
    {
        $race = $this->races->findById($this->idParam($request));
        if (!$race instanceof Race) {
            throw new NotFoundException('Race not found.');
        }

        return $race;
    }

    private function requireScheduled(Race $race, string $message): void
    {
        if (!$race->isScheduled()) {
            throw new HttpException(409, $message);
        }
    }

    private function entries(Race $race): array
    {
        return array_map(fn (array $row): array => [
            'rider_id' => (int) $row['rider_id'],
            'number' => (int) $row['number'],
            'rider_name' => $row['rider_name'],
            'team_name' => $row['team_name'],
            'team_color' => $row['team_color'],
            'grid_pos' => $row['grid_pos'] !== null ? (int) $row['grid_pos'] : null,
            'final_pos' => $row['final_pos'] !== null ? (int) $row['final_pos'] : null,
            'total_time' => $row['total_time'] !== null ? (float) $row['total_time'] : null,
            'points' => (int) $row['points'],
        ], $this->races->entries($race->getId()));
    }

    private function validated(array $input): array
    {
        $race = [
            'name' => trim((string) ($input['name'] ?? '')),
            'track' => trim((string) ($input['track'] ?? '')),
            'laps' => $input['laps'] ?? null,
            'scheduled_at' => trim((string) ($input['scheduled_at'] ?? '')),
        ];

        $errors = (new Validator($race))
            ->required('name')->length('name', 3, 80)
            ->required('track')
            ->required('laps')->integer('laps', 1, 50)
            ->required('scheduled_at')
            ->errors();

        if (!isset($errors['track']) && !in_array($race['track'], $this->tracks->names(), true)) {
            $errors['track'] = 'Choose a track from the list.';
        }

        $scheduledAt = null;
        if (!isset($errors['scheduled_at'])) {
            $scheduledAt = $this->parseUtc($race['scheduled_at']);
            if ($scheduledAt === null) {
                $errors['scheduled_at'] = 'Must be a date and time like 2027-03-01T14:00:00Z.';
            } elseif ($scheduledAt <= new DateTimeImmutable('now', new DateTimeZone('UTC'))) {
                $errors['scheduled_at'] = 'The start time must be in the future.';
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return [
            'name' => $race['name'],
            'track' => $race['track'],
            'laps' => (int) $race['laps'],
            'scheduled_at' => $scheduledAt->format('Y-m-d H:i:s'),
        ];
    }

    private function parseUtc(string $value): ?DateTimeImmutable
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2}(\.\d+)?)?(Z|[+-]\d{2}:\d{2})$/', $value)) {
            return null;
        }

        try {
            return (new DateTimeImmutable($value))->setTimezone(new DateTimeZone('UTC'));
        } catch (Exception) {
            return null;
        }
    }

    private function validatedEntries(mixed $entries): array
    {
        if (!is_array($entries) || !array_is_list($entries)) {
            throw new ValidationException(['entries' => 'Send the grid as a list of {rider_id, grid_pos}.']);
        }

        $activeRiders = $this->races->activeRiderIds();
        $count = count($entries);
        $riders = [];
        $positions = [];
        $clean = [];

        foreach ($entries as $index => $entry) {
            $riderId = filter_var($entry['rider_id'] ?? null, FILTER_VALIDATE_INT);
            $gridPos = filter_var($entry['grid_pos'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $count]]);

            if ($riderId === false || !in_array($riderId, $activeRiders, true)) {
                throw new ValidationException(["entries.$index" => 'Unknown or inactive rider.']);
            }
            if ($gridPos === false) {
                throw new ValidationException(["entries.$index" => "Grid position must be from 1 to $count."]);
            }
            if (isset($riders[$riderId])) {
                throw new ValidationException(["entries.$index" => 'A rider can only appear once on the grid.']);
            }
            if (isset($positions[$gridPos])) {
                throw new ValidationException(["entries.$index" => "Grid position $gridPos is used twice."]);
            }

            $riders[$riderId] = true;
            $positions[$gridPos] = true;
            $clean[] = ['rider_id' => $riderId, 'grid_pos' => $gridPos];
        }

        usort($clean, fn (array $a, array $b): int => $a['grid_pos'] <=> $b['grid_pos']);

        return $clean;
    }

    private function slug(string $name): string
    {
        $slug = strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $name), '-'));

        return $slug !== '' ? $slug : 'race';
    }
}
