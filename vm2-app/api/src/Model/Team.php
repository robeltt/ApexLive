<?php

declare(strict_types=1);

namespace App\Model;

use JsonSerializable;

class Team implements JsonSerializable
{
    public function __construct(
        private ?int $id,
        private string $name,
        private string $maker,
        private string $color
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self((int) $row['id'], $row['name'], $row['maker'], $row['color']);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getMaker(): string
    {
        return $this->maker;
    }

    public function getColor(): string
    {
        return $this->color;
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'maker' => $this->maker,
            'color' => $this->color,
        ];
    }
}