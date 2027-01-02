<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\HttpException;
use App\Core\ValidationException;
use App\Core\Validator;
use App\Gateway\LoginAttemptGateway;
use App\Gateway\UserGateway;
use App\Model\User;
use PDOException;

class AccountService
{
    private const THROTTLE_MINUTES = 15;
    private const BLOCK_AFTER = 10;

    public function __construct(
        private UserGateway $users,
        private LoginAttemptGateway $attempts,
        private AuthService $auth
    ) {
    }

    public function changeEmail(User $user, array $input, string $ip): User
    {
        $email = strtolower(trim($this->text($input, 'email')));

        (new Validator(['email' => $email, 'current_password' => $this->text($input, 'current_password')]))
            ->required('email')
            ->length('email', 3, 120)
            ->email('email')
            ->required('current_password')
            ->validate();

        $this->confirmPassword($user, $this->text($input, 'current_password'), $ip);

        if ($email === $user->getEmail()) {
            throw new ValidationException(['email' => 'This is already your email address.']);
        }
        if ($this->users->emailExists($email)) {
            throw $this->emailTaken();
        }

        try {
            $this->users->updateEmail($user->getId(), $email);
        } catch (PDOException $e) {
            throw ($e->errorInfo[0] ?? '') === '23000' ? $this->emailTaken() : $e;
        }

        return $this->users->findById($user->getId());
    }

    public function changePassword(User $user, array $input, string $ip): User
    {
        $current = $this->text($input, 'current_password');
        $new = $this->text($input, 'new_password');

        (new Validator(['current_password' => $current, 'new_password' => $new]))
            ->required('current_password')
            ->required('new_password')
            ->pattern('new_password', Validator::PASSWORD, 'Use 8 to 72 characters with at least one letter and one digit.')
            ->validate();

        $this->confirmPassword($user, $current, $ip);

        if ($new === $current) {
            throw new ValidationException(['new_password' => 'Choose a password that is different from the current one.']);
        }

        $this->users->updatePasswordHash($user->getId(), password_hash($new, PASSWORD_DEFAULT));

        return $this->auth->endOtherSessions($user->getId());
    }

    private function confirmPassword(User $user, string $password, string $ip): void
    {
        $failures = $this->attempts->recentFailures($user->getUsername(), $ip, self::THROTTLE_MINUTES);
        if ($failures >= self::BLOCK_AFTER) {
            throw new HttpException(429, 'Too many wrong passwords. Try again in ' . self::THROTTLE_MINUTES . ' minutes.');
        }

        if (!password_verify($password, $user->getPasswordHash())) {
            $this->attempts->record($user->getUsername(), $ip, false);
            throw new ValidationException(['current_password' => 'This is not your current password.']);
        }
    }

    private function emailTaken(): HttpException
    {
        return new HttpException(409, 'This email address is already used.', ['email' => 'An account with this email already exists.']);
    }

    private function text(array $input, string $field): string
    {
        $value = $input[$field] ?? '';

        return is_string($value) ? $value : '';
    }
}
