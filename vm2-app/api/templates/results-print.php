<?php

declare(strict_types=1);

$e = fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

$lapTime = function (?float $seconds): string {
    if ($seconds === null) {
        return '—';
    }
    $minutes = intdiv((int) floor($seconds), 60);

    return sprintf('%d:%06.3f', $minutes, $seconds - $minutes * 60);
};

$winnerTime = $entries[0]['total_time'] ?? null;
$bestLaps = array_filter(array_column($entries, 'best_lap'), fn ($lap) => $lap !== null);
$fastest = $bestLaps === [] ? null : min($bestLaps);
$start = new DateTimeImmutable($race['scheduled_at']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Results · <?= $e($race['name']) ?> · ApexLive</title>
    <link rel="stylesheet" href="/css/print.css">
</head>
<body>
    <p class="hint">Press Ctrl + P (or Cmd + P on a Mac) to print or save this page as a PDF.</p>
    <header>
        <div>
            <h1><?= $e($race['name']) ?> · Results</h1>
            <p><?= $e($race['track']) ?> · <?= $e($race['laps']) ?> laps · <time datetime="<?= $e($race['scheduled_at']) ?>"><?= $e($start->format('j F Y, H:i')) ?> UTC</time></p>
        </div>
        <div class="brand">Apex<span>Live</span></div>
    </header>

    <table>
        <caption>Classification</caption>
        <thead>
            <tr>
                <th scope="col">Pos</th>
                <th scope="col">No.</th>
                <th scope="col">Rider</th>
                <th scope="col">Team</th>
                <th scope="col" class="num">Grid</th>
                <th scope="col" class="num">Laps</th>
                <th scope="col" class="num">Time / gap</th>
                <th scope="col" class="num">Best lap</th>
                <th scope="col" class="num">Points</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($entries as $entry): ?>
                <tr>
                    <th scope="row"><?= $entry['final_pos'] !== null ? $e($entry['final_pos']) : 'DNF' ?></th>
                    <td><?= $e($entry['number']) ?></td>
                    <td><?= $e($entry['rider_name']) ?></td>
                    <td><svg class="swatch" viewBox="0 0 1 1" aria-hidden="true"><rect width="1" height="1" fill="<?= $e($entry['team_color']) ?>"/></svg><?= $e($entry['team_name']) ?></td>
                    <td class="num"><?= $entry['grid_pos'] !== null ? $e($entry['grid_pos']) : '—' ?></td>
                    <td class="num"><?= $e($entry['laps_done']) ?></td>
                    <td class="num">
                        <?php if ($entry['total_time'] === null): ?>
                            —
                        <?php elseif ($entry['final_pos'] === 1 || $winnerTime === null): ?>
                            <?= $e($lapTime($entry['total_time'])) ?>
                        <?php else: ?>
                            +<?= $e(number_format($entry['total_time'] - $winnerTime, 3, '.', '')) ?>
                        <?php endif; ?>
                    </td>
                    <td class="num<?= $fastest !== null && $entry['best_lap'] === $fastest ? ' fastest' : '' ?>"><?= $e($lapTime($entry['best_lap'])) ?></td>
                    <td class="num"><?= $e($entry['points']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <footer>
        <?php if ($fastest !== null): ?>
            <p>Fastest lap: <?= $e($lapTime($fastest)) ?> (shown in bold).</p>
        <?php endif; ?>
        <p>Printed from ApexLive, a university project. These results are simulated. ApexLive is not connected to MotoGP, the teams or the riders.</p>
    </footer>
</body>
</html>
