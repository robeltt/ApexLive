<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\HttpException;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Core\Validator;
use App\Gateway\RememberTokenGateway;
use App\Gateway\UserGateway;
use App\Model\User;
use App\Service\AuthService;

class AdminUserController extends AdminController
{
    public function __construct(AuthService $auth, private UserGateway $users, private RememberTokenGateway $tokens)
    {
        parent::__construct($auth);
    }

    public function index(Request $request): Response
    {
        $this->adminOnly($request);

        $filters = ['q' => $request->query('q'), 'role' => $request->query('role')];
        (new Validator($filters))
            ->length('q', 1, 60)
            ->in('role', User::ROLES)
            ->validate();

        return $this->ok($this->users->search($filters['q'] ?: null, $filters['role'] ?: null));
    }

    public function update(Request $request): Response
    {
        $admin = $this->adminOnly($request);
        $user = $this->existingUser($request);
        $input = $request->all();

        $changes = [
            'role' => array_key_exists('role', $input) ? $input['role'] : null,
            'is_active' => array_key_exists('is_active', $input) ? $input['is_active'] : null,
        ];

        if ($changes['role'] === null && $changes['is_active'] === null) {
            throw new ValidationException(['role' => 'Send a new role, a new is_active value, or both.']);
        }

        (new Validator($changes))
            ->in('role', User::ROLES)
            ->boolean('is_active')
            ->validate();

        $active = $changes['is_active'] !== null ? filter_var($changes['is_active'], FILTER_VALIDATE_BOOLEAN) : null;

        if ($user->getId() === $admin->getId()) {
            if ($changes['role'] !== null && $changes['role'] !== $user->getRole()) {
                throw new HttpException(409, 'You cannot change your own role. Ask another admin.');
            }
            if ($active === false) {
                throw new HttpException(409, 'You cannot disable your own account.');
            }
        }

        if ($changes['role'] !== null) {
            $this->users->updateRole($user->getId(), $changes['role']);
        }
        if ($active !== null) {
            $this->users->updateActive($user->getId(), $active);
            if (!$active) {
                $this->tokens->deleteForUser($user->getId());
            }
        }

        return $this->ok($this->users->findById($user->getId()));
    }

    public function delete(Request $request): Response
    {
        $admin = $this->adminOnly($request);
        $user = $this->existingUser($request);

        if ($user->getId() === $admin->getId()) {
            throw new HttpException(409, 'You cannot delete your own account.');
        }

        $this->users->delete($user->getId());

        return Response::noContent();
    }

    private function existingUser(Request $request): User
    {
        $user = $this->users->findById($this->idParam($request));
        if (!$user instanceof User) {
            throw new NotFoundException('User not found.');
        }

        return $user;
    }
}