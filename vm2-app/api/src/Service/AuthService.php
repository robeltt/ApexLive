<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Session;
use App\Core\ValidationException;
use App\Core\Validator;
use App\Gateway\LoginAttemptGateway;
use App\Gateway\RememberTokenGateway;
use App\Gateway\UserGateway;
use App\Model\User;
use PDOException;

class AuthService
{
    public const REMEMBER_COOKIE = 'apexlive_remember';

    private const REMEMBER_DAYS = 30;
    private const THROTTLE_MINUTES = 15;
    private const CAPTCHA_AFTER = 5;
    private const BLOCK_AFTER = 10;
    private const TIMING_HASH = '$2y$10$tjSFkQcrDjz3wy/Stuui1.C6Qv4m89o9yFnExLlJfEPlF2m1R1cPO';

    private ?User $user = null;

    public function __construct(
        private UserGateway $users,
        private RememberTokenGateway $tokens,
        private LoginAttemptGateway $attempts,
        private Session $session,
        private CaptchaVerifier $captcha
    ) {
    }

    public function register(array $input): User
    {
        $input['username'] = trim((string) ($input['username'] ?? ''));
        $input['email'] = strtolower(trim((string) ($input['email'] ?? '')));
        $password = (string) ($input['password'] ?? '');

        (new Validator($input))
            ->required('username')
            ->pattern('username', Validator::USERNAME, 'Use 3 to 30 letters, digits or underscores.')
            ->required('email')
            ->length('email', 3, 120)
            ->email('email')
            ->required('password')
            ->pattern('password', Validator::PASSWORD, 'Use 8 to 72 characters with at least one letter and one digit.')
            ->validate();

        $conflicts = [];
        if ($this->users->usernameExists($input['username'])) {
            $conflicts['username'] = 'This username is already taken.';
        }
        if ($this->users->emailExists($input['email'])) {
            $conflicts['email'] = 'An account with this email already exists.';
        }
        if ($conflicts !== []) {
            throw new HttpException(409, 'This account already exists.', $conflicts);
        }

        try {
            $id = $this->users->insert($input['username'], $input['email'], password_hash($password, PASSWORD_DEFAULT));
        } catch (PDOException $e) {
            if (($e->errorInfo[0] ?? '') === '23000') {
                throw new HttpException(409, 'This account already exists.');
            }
            throw $e;
        }

        $user = $this->users->findById($id);
        $this->startUserSession($user);

        return $user;
    }

    public function login(array $input, string $ip): User
    {
        $username = trim((string) ($input['username'] ?? ''));
        $password = (string) ($input['password'] ?? '');

        (new Validator(['username' => $username, 'password' => $password]))
            ->required('username')
            ->length('username', 1, 30)
            ->required('password')
            ->validate();

        $failures = $this->attempts->recentFailures($username, $ip, self::THROTTLE_MINUTES);
        if ($failures >= self::BLOCK_AFTER) {
            throw new HttpException(429, 'Too many failed login attempts. Try again in ' . self::THROTTLE_MINUTES . ' minutes.');
        }
        if ($failures >= self::CAPTCHA_AFTER) {
            $this->checkCaptcha($input['captcha'] ?? null, $ip);
        }

        $user = $this->users->findByUsername($username);
        $passwordOk = password_verify($password, $user?->getPasswordHash() ?? self::TIMING_HASH);
        $valid = $user !== null && $passwordOk && $user->isActive();

        $this->attempts->record($username, $ip, $valid);

        if (!$valid) {
            $details = $failures + 1 >= self::CAPTCHA_AFTER ? ['captcha' => 'Please complete the security check.'] : [];
            throw new HttpException(401, 'Invalid username or password.', $details);
        }

        if (password_needs_rehash($user->getPasswordHash(), PASSWORD_DEFAULT)) {
            $this->users->updatePasswordHash($user->getId(), password_hash($password, PASSWORD_DEFAULT));
            $user = $this->users->findById($user->getId());
        }

        $this->startUserSession($user);
        if (filter_var($input['remember'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $this->issueRememberToken($user->getId());
        }

        return $user;
    }

    public function logout(): void
    {
        $cookie = $this->session->cookie(self::REMEMBER_COOKIE);
        if ($cookie !== null) {
            $this->tokens->deleteBySelector(explode(':', $cookie, 2)[0]);
            $this->session->deleteCookie(self::REMEMBER_COOKIE);
        }
        $this->session->destroy();
        $this->user = null;
    }

    public function currentUser(): ?User
    {
        if ($this->user !== null) {
            return $this->user;
        }

        $userId = $this->session->get('uid');
        $user = $userId !== null ? $this->users->findById((int) $userId) : $this->restoreFromRememberCookie();

        if ($user === null) {
            return null;
        }
        if (!$user->isActive() || !$this->sessionMatches($user)) {
            $this->logout();

            return null;
        }

        return $this->user = $user;
    }

    public function endOtherSessions(int $userId): User
    {
        $remembered = $this->session->cookie(self::REMEMBER_COOKIE) !== null;
        $this->tokens->deleteForUser($userId);

        $user = $this->users->findById($userId);
        $this->startUserSession($user);
        if ($remembered) {
            $this->issueRememberToken($userId);
        }

        return $user;
    }

    public function requireUser(): User
    {
        $user = $this->currentUser();
        if ($user === null) {
            throw new HttpException(401, 'Please log in first.');
        }

        return $user;
    }

    public function requireRole(string ...$roles): User
    {
        $user = $this->requireUser();
        if (!$user->hasRole(...$roles)) {
            throw new HttpException(403, 'You do not have permission to do this.');
        }

        return $user;
    }

    public function verifyCsrf(Request $request): void
    {
        $sent = $request->header('X-CSRF-Token') ?? '';
        $expected = $this->session->get('csrf');
        if (!is_string($expected) || !hash_equals($expected, $sent)) {
            throw new HttpException(403, 'Missing or invalid security token. Reload the page and try again.');
        }
    }

    public function csrfToken(): string
    {
        return $this->session->csrfToken();
    }

    public function captchaSiteKey(): string
    {
        return $this->captcha->siteKey();
    }

    private function checkCaptcha(mixed $token, string $ip): void
    {
        if (!is_string($token) || !$this->captcha->verify($token, $ip)) {
            throw new ValidationException(['captcha' => 'Please complete the security check.']);
        }
    }

    private function startUserSession(User $user): void
    {
        $this->session->regenerate();
        $this->session->set('uid', $user->getId());
        $this->session->set('role', $user->getRole());
        $this->session->set('fingerprint', $this->fingerprint($user));
        $this->session->newCsrfToken();
        $this->user = $user;
    }

    private function sessionMatches(User $user): bool
    {
        $saved = $this->session->get('fingerprint');

        return is_string($saved) && hash_equals($saved, $this->fingerprint($user));
    }

    private function fingerprint(User $user): string
    {
        return hash('sha256', $user->getPasswordHash());
    }

    private function issueRememberToken(int $userId): void
    {
        $selector = bin2hex(random_bytes(12));
        $validator = bin2hex(random_bytes(32));
        $expires = time() + self::REMEMBER_DAYS * 86400;

        $this->tokens->deleteExpired();
        $this->tokens->create($userId, $selector, hash('sha256', $validator), gmdate('Y-m-d H:i:s', $expires));
        $this->session->setCookie(self::REMEMBER_COOKIE, $selector . ':' . $validator, $expires);
    }

    private function restoreFromRememberCookie(): ?User
    {
        $cookie = $this->session->cookie(self::REMEMBER_COOKIE);
        if ($cookie === null) {
            return null;
        }

        $parts = explode(':', $cookie, 2);
        $token = count($parts) === 2 ? $this->tokens->findValid($parts[0]) : null;

        if ($token === null || !hash_equals($token['validator_hash'], hash('sha256', $parts[1]))) {
            if ($token !== null) {
                $this->tokens->deleteForUser((int) $token['user_id']);
            }
            $this->session->deleteCookie(self::REMEMBER_COOKIE);

            return null;
        }

        $this->tokens->deleteBySelector($parts[0]);
        $user = $this->users->findById((int) $token['user_id']);
        if ($user === null || !$user->isActive()) {
            $this->session->deleteCookie(self::REMEMBER_COOKIE);

            return null;
        }

        $this->startUserSession($user);
        $this->issueRememberToken($user->getId());

        return $user;
    }
}
