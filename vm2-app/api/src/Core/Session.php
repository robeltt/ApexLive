<?php

declare(strict_types=1);

namespace App\Core;

class Session
{
    private const IDLE_TIMEOUT = 1800;

    private bool $started = false;

    public function __construct(private bool $secureCookies)
    {
    }

    public function start(): void
    {
        if ($this->started) {
            return;
        }

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $this->secureCookies,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
        $this->started = true;

        $lastActivity = $_SESSION['last_activity'] ?? null;
        if ($lastActivity !== null && time() - $lastActivity > self::IDLE_TIMEOUT) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        $_SESSION['last_activity'] = time();
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->start();

        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->start();
        $_SESSION[$key] = $value;
    }

    public function remove(string $key): void
    {
        $this->start();
        unset($_SESSION[$key]);
    }

    public function regenerate(): void
    {
        $this->start();
        session_regenerate_id(true);
    }

    public function destroy(): void
    {
        $this->start();
        $_SESSION = [];
        $this->deleteCookie(session_name());
        session_destroy();
        $this->started = false;
    }

    public function csrfToken(): string
    {
        $token = $this->get('csrf');
        if ($token === null) {
            $token = bin2hex(random_bytes(32));
            $this->set('csrf', $token);
        }

        return $token;
    }

    public function newCsrfToken(): string
    {
        $this->remove('csrf');

        return $this->csrfToken();
    }

    public function cookie(string $name): ?string
    {
        $value = $_COOKIE[$name] ?? null;

        return is_string($value) ? $value : null;
    }

    public function setCookie(string $name, string $value, int $expires): void
    {
        setcookie($name, $value, [
            'expires' => $expires,
            'path' => '/',
            'secure' => $this->secureCookies,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        $_COOKIE[$name] = $value;
    }

    public function deleteCookie(string $name): void
    {
        $this->setCookie($name, '', time() - 3600);
        unset($_COOKIE[$name]);
    }
}