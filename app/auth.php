<?php
declare(strict_types=1);

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function requireLogin(): void
{
    $user = currentUser();
    if (!$user) {
        flash('Please sign in to continue.', 'error');
        redirect('login');
    }

    // Recheck account status so a disabled account cannot keep using an old session.
    global $pdo;
    $statement = $pdo->prepare('SELECT is_active FROM users WHERE id = :id');
    $statement->execute(['id' => $user['id']]);
    if ((int) $statement->fetchColumn() !== 1) {
        unset($_SESSION['user']);
        flash('This account is inactive. Contact the system administrator.', 'error');
        redirect('login');
    }
}

function requireRole(array $allowedRoles): void
{
    requireLogin();
    if (!in_array(currentUser()['role'], $allowedRoles, true)) {
        http_response_code(403);
        exit('You do not have permission to open this page.');
    }
}

function hasRole(array $roles): bool
{
    return currentUser() !== null && in_array(currentUser()['role'], $roles, true);
}
