<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

function getLoggedInUser(): ?array
{
    return $_SESSION['auth_user'] ?? null;
}

function requireLogin(): void
{
    if (getLoggedInUser() !== null) {
        return;
    }

    header('Location: login.php');
    exit;
}

function loginUser(string $username, string $password): bool
{
    $sql = 'SELECT id, username, full_name, password_hash, is_active
            FROM users
            WHERE username = :username
            LIMIT 1';
    $stmt = db()->prepare($sql);
    $stmt->execute([':username' => $username]);
    $user = $stmt->fetch();

    if (!$user || (int) $user['is_active'] !== 1) {
        return false;
    }

    if (!password_verify($password, (string) $user['password_hash'])) {
        return false;
    }

    $_SESSION['auth_user'] = [
        'id' => (int) $user['id'],
        'username' => $user['username'],
        'full_name' => $user['full_name'],
    ];

    return true;
}

function logoutUser(): void
{
    unset($_SESSION['auth_user']);
}
