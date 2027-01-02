<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\HttpException;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Gateway\RaceGateway;
use App\Model\Race;

class RaceController extends BaseController
{
    private const STATUSES = [Race::STATUS_SCHEDULED, Race::STATUS_LIVE, Race::STATUS_FINISHED, Race::STATUS_CANCELLED];

    public function __construct(private RaceGateway $races, private string $templateDir)
    {
    }

    public function index(Request $request): Response
    {
        $filters = ['status' => $request->query('status')];
        (new Validator($filters))->in('status', self::STATUSES)->validate();

        $winners = $this->races->winners();
        $races = array_map(fn (Race $race): array => $race->jsonSerialize() + [
            'winner' => $race->isFinished() ? ($winners[$race->getId()] ?? null) : null,
        ], $this->races->findByStatus($filters['status'] ?: null));

        return $this->cached($request, $this->ok($races));
    }

    public function show(Request $request): Response
    {
        $race = $this->existingRace($request);

        return $this->cached($request, $this->ok(['race' => $race, 'entries' => $this->races->classification($race->getId())]));
    }

    public function printResults(Request $request): Response
    {
        $race = $this->existingRace($request);
        if (!$race->isFinished()) {
            throw new HttpException(409, 'Results can only be printed after the race has finished.');
        }

        $html = $this->render('results-print.php', [
            'race' => $race->jsonSerialize(),
            'entries' => $this->races->classification($race->getId()),
        ]);

        return $this->cached($request, (new Response(200, $html))->withHeader('Content-Type', 'text/html; charset=utf-8'));
    }

    private function existingRace(Request $request): Race
    {
        $race = $this->races->findById($this->idParam($request));
        if (!$race instanceof Race) {
            throw new NotFoundException('Race not found.');
        }

        return $race;
    }

    private function render(string $template, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require $this->templateDir . '/' . $template;

        return (string) ob_get_clean();
    }
}
