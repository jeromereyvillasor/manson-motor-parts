<?php
declare(strict_types=1);

function loginUser(array $user): void
{
    startSecureSession();
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int)$user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'],
    ];
    $_SESSION['last_activity'] = time();
}

function logoutUser(): void
{
    startSecureSession();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function user(): ?array
{
    startSecureSession();
    if (empty($_SESSION['user'])) {
        return null;
    }

    if (!empty($_SESSION['last_activity']) && (time() - (int)$_SESSION['last_activity']) > SESSION_TIMEOUT) {
        logoutUser();
        return null;
    }

    $_SESSION['last_activity'] = time();
    return $_SESSION['user'];
}

function requireAuth(array $roles = []): array
{
    $u = user();
    if (!$u) {
        fail('Unauthorized', 401);
    }

    if (!empty($roles) && !in_array($u['role'], $roles, true)) {
        fail('Forbidden', 403);
    }

    return $u;
}
