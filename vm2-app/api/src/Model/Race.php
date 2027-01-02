<?php

declare(strict_types=1);

namespace App\Model;

use JsonSerializable;

class Race implements JsonSerializable
{
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_LIVE = 'live';
    public const STATUS_FINISHED = 'finished';
    public const STATUS_CANCELLED = 'cancelled';

    public function __construct(
        private ?int $id,
        private string $name,
        private string $track,
        private int $laps,
        private string $scheduledAt,
        private string $status,
        private ?string $startedAt,
        private ?string $finishedAt,
        private int $entryCount = 0
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            $row['name'],
            $row['track'],
            (int) $row['laps'],
            $row['scheduled_at'],
            $row['status'],
            $row['started_at'],
            $row['finished_at'],
            (int) ($row['entry_count'] ?? 0)
        );
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getTrack(): string
    {
        return $this->track;
    }

    public function getLaps(): int
    {
        return $this->laps;
    }

    public function getStartedAt(): ?string
    {
        return $this->startedAt;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function isScheduled(): bool
    {
        return $this->status === self::STATUS_SCHEDULED;
    }

    public function isLive(): bool
    {
        return $this->status === self::STATUS_LIVE;
    }

    public function isFinished(): bool
    {
        return $this->status === self::STATUS_FINISHED;
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'track' => $this->track,
            'laps' => $this->laps,
            'scheduled_at' => self::iso($this->scheduledAt),
            'status' => $this->status,
            'started_at' => self::iso($this->startedAt),
            'finished_at' => self::iso($this->finishedAt),
            'entry_count' => $this->entryCount,
        ];
    }

    private static function iso(?string $utc): ?string
    {
        return $utc === null ? null : str_replace(' ', 'T', $utc) . 'Z';
    }
}
