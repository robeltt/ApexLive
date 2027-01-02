<?php

declare(strict_types=1);

namespace App\Service;

class ScoringService
{
    private const RACE_POINTS = [25, 20, 16, 13, 11, 10, 9, 8, 7, 6, 5, 4, 3, 2, 1];
    private const EXACT_PLACE = 10;
    private const OTHER_PODIUM_PLACE = 4;
    private const ALL_EXACT_BONUS = 5;

    public function racePoints(int $position): int
    {
        return self::RACE_POINTS[$position - 1] ?? 0;
    }

    public function predictionPoints(array $picks, array $podium): int
    {
        $points = 0;
        $exact = 0;

        foreach ($picks as $place => $riderId) {
            if (($podium[$place] ?? null) === $riderId) {
                $points += self::EXACT_PLACE;
                $exact++;
            } elseif (in_array($riderId, $podium, true)) {
                $points += self::OTHER_PODIUM_PLACE;
            }
        }

        return $exact === 3 ? $points + self::ALL_EXACT_BONUS : $points;
    }
}
