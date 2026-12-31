<?php

declare(strict_types=1);

use App\Core\Validator;
use App\Db\DatabaseAdapterFactory;
use App\Gateway\UserGateway;
use App\Model\User;

require __DIR__ . '/../vendor/autoload.php';

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$users = new UserGateway(DatabaseAdapterFactory::create(DatabaseAdapterFactory::WRITE));

$accounts = [
    'DEMO_ADMIN' => User::ROLE_ADMIN,
    'DEMO_FAN' => User::ROLE_USER,
];

foreach ($accounts as $prefix => $role) {
    $username = trim((string) getenv($prefix . '_USERNAME'));
    $email = strtolower(trim((string) getenv($prefix . '_EMAIL')));
    $password = (string) getenv($prefix . '_PASSWORD');

    if ($username === '' || $email === '' || $password === '') {
        fwrite(STDERR, "Skipped $prefix: set {$prefix}_USERNAME, {$prefix}_EMAIL and {$prefix}_PASSWORD in .env.\n");
        continue;
    }
    if (
        !preg_match(Validator::USERNAME, $username)
        || !preg_match(Validator::PASSWORD, $password)
        || filter_var($email, FILTER_VALIDATE_EMAIL) === false
    ) {
        fwrite(STDERR, "Skipped $prefix: the username, email or password does not follow the rules.\n");
        continue;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $existing = $users->findByUsername($username);

    if ($existing === null) {
        $users->insert($username, $email, $hash, $role);
        echo "Created $role account $username.\n";
    } else {
        $users->updatePasswordHash($existing->getId(), $hash);
        $users->updateRole($existing->getId(), $role);
        echo "Updated $role account $username.\n";
    }
}