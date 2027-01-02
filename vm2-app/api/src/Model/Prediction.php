<?php

declare(strict_types=1);

namespace App\Model;

use JsonSerializable;

class Prediction implements JsonSerializable
{
    public function __construct(
        private int $id,
        private int $userId,
        private Race $race,
        private array $picks,
        private ?int $pointsAwarded
    ) {
    }

    public static function fromRow(array $row): self
    {
        $picks = [];
        foreach ([1, 2, 3] as $position) {
            $picks[] = [
                'position' => $position,
                'rider_id' => (int) $row["p{$position}_rider_id"],
                'number' => (int) $row["p{$position}_number"],
                'rider_name' => $row["p{$position}_name"],
                'team_color' => $row["p{$position}_color"],
            ];
        }

        return new self(
            (int) $row['id'],
            (int) $row['user_id'],
            Race::fromRow(['id' => $row['race_id']] + $row),
            $picks,
            $row['points_awarded'] !== null ? (int) $row['points_awarded'] : null
        );
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getRace(): Race
    {
        return $this->race;
    }

    public function getPicks(): array
    {
        return $this->picks;
    }

    public function getPointsAwarded(): ?int
    {
        return $this->pointsAwarded;
    }

    public function jsonSerialize(): array
    {
        $race = $this->race->jsonSerialize();

        return [
            'id' => $this->id,
            'race' => [
                'id' => $race['id'],
                'name' => $race['name'],
                'track' => $race['track'],
                'scheduled_at' => $race['scheduled_at'],
                'status' => $race['status'],
            ],
            'picks' => $this->picks,
            'points_awarded' => $this->pointsAwarded,
        ];
    }
}
