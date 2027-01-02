<?php

declare(strict_types=1);

namespace App\Service;

class TrackCatalog
{
    private ?array $tracks = null;

    public function __construct(private string $file)
    {
    }

    public function all(): array
    {
        return array_map(
            fn (array $track): array => ['name' => $track['name'], 'length' => $track['length']],
            $this->load()
        );
    }

    public function names(): array
    {
        return array_column($this->load(), 'name');
    }

    public function find(string $name): ?array
    {
        foreach ($this->load() as $track) {
            if ($track['name'] === $name) {
                return $track;
            }
        }

        return null;
    }

    private function load(): array
    {
        return $this->tracks ??= json_decode((string) file_get_contents($this->file), true, 512, JSON_THROW_ON_ERROR);
    }
}
