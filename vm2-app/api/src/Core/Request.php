<?php

declare(strict_types=1);

namespace App\Core;

class Request
{
    private array $params = [];

    public function __construct(
        private string $method,
        private string $path,
        private array $query,
        private array $body,
        private array $server
    ) {
    }

    public static function fromGlobals(): self
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $path = rtrim($path, '/') ?: '/';

        return new self($method, $path, $_GET, self::readBody(), $_SERVER);
    }

    private static function readBody(): array
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input') ?: '';
            if ($raw === '') {
                return [];
            }
            $data = json_decode($raw, true);
            if (!is_array($data)) {
                throw new HttpException(400, 'The request body is not valid JSON.');
            }

            return $data;
        }

        return $_POST;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function query(string $name, mixed $default = null): mixed
    {
        $value = $this->query[$name] ?? $default;

        return is_string($value) ? trim($value) : $value;
    }

    public function input(string $name, mixed $default = null): mixed
    {
        $value = $this->body[$name] ?? $default;

        return is_string($value) ? trim($value) : $value;
    }

    public function all(): array
    {
        return $this->body;
    }

    public function param(string $name): ?string
    {
        return $this->params[$name] ?? null;
    }

    public function withParams(array $params): self
    {
        $copy = clone $this;
        $copy->params = $params;

        return $copy;
    }

    public function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        $value = $this->server[$key] ?? null;

        return is_string($value) ? $value : null;
    }

    public function clientIp(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '');
    }
}