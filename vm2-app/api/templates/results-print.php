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
    <style>
        body { margin: 0; padding: 2rem; font-family: system-ui, "Segoe UI", Arial, sans-serif; color: #111; background: #fff; }
        header { display: flex; justify-content: space-between; align-items: flex-end; gap: 1rem; border-bottom: 3px solid #e10600; padding-bottom: 0.75rem; margin-bottom: 1.5rem; }
        .brand { font-weight: 900; font-size: 1.4rem; letter-spacing: -0.02em; }
        .brand span { color: #e10600; }
        h1 { margin: 0 0 0.25rem; font-size: 1.6rem; }
        p { margin: 0; color: #444; }
        table { width: 100%; border-collapse: collapse; font-size: 0.95rem; }
        caption { text-align: left; font-weight: 700; padding: 0 0 0.5rem; }
        th, td { padding: 0.45rem 0.6rem; text-align: left; border-bottom: 1px solid #ddd; }
        thead th { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: #555; border-bottom: 2px solid #111; }
        tbody tr:nth-child(even) { background: #f4f4f4; }
        .num { text-align: right; font-variant-numeric: tabular-nums; }
        .swatch { display: inline-block; width: 0.7rem; height: 0.7rem; border-radius: 2px; margin-right: 0.4rem; vertical-align: middle; }
        .fastest { font-weight: 700; }
        footer { margin-top: 1.5rem; font-size: 0.8rem; color: #666; }
        .hint { margin-bottom: 1rem; padding: 0.6rem 0.8rem; background: #fff4e5; border: 1px solid #f3c27a; border-radius: 6px; }
        @media print {
            body { padding: 0; }
            .hint { display: none; }
            tbody tr:nth-child(even) { background: #eee; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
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
                    <td><span class="swatch" style="background: <?= $e($entry['team_color']) ?>"></span><?= $e($entry['team_name']) ?></td>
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
