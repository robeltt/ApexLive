<?php

declare(strict_types=1);

namespace App\Model;

use JsonSerializable;

class Rider implements JsonSerializable
{
    public function __construct(
        private ?int $id,
        private int $number,
        private string $firstName,
        private string $lastName,
        private int $teamId,
        private string $nationality,
        private ?string $birthDate,
        private float $basePace,
        private ?string $photoPath,
        private bool $active,
        private ?Team $team = null
    ) {
    }

    public static function fromRow(array $row): self
    {
        $team = isset($row['team_name'])
            ? new Team((int) $row['team_id'], $row['team_name'], $row['team_maker'], $row['team_color'])
            : null;

        return new self(
            (int) $row['id'],
            (int) $row['number'],
            $row['first_name'],
            $row['last_name'],
            (int) $row['team_id'],
            $row['nationality'],
            $row['birth_date'],
            (float) $row['base_pace'],
            $row['photo_path'],
            (bool) $row['is_active'],
            $team
        );
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumber(): int
    {
        return $this->number;
    }

    public function getFullName(): string
    {
        return $this->firstName . ' ' . $this->lastName;
    }

    public function getTeamId(): int
    {
        return $this->teamId;
    }

    public function getBasePace(): float
    {
        return $this->basePace;
    }

    public function getPhotoPath(): ?string
    {
        return $this->photoPath;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function getTeam(): ?Team
    {
        return $this->team;
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'full_name' => $this->getFullName(),
            'nationality' => $this->nationality,
            'birth_date' => $this->birthDate,
            'base_pace' => $this->basePace,
            'photo_url' => $this->photoPath,
            'is_active' => $this->active,
            'team' => $this->team,
        ];
    }
}