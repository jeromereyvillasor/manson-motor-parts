<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
startSecureSession();

$action = query('action', 'me');
$method = requestMethod();

try {
    if ($action === 'csrf' && $method === 'GET') {
        ok(['csrf_token' => csrfToken()]);
    }

    if ($action === 'login' && $method === 'POST') {
        $data = body();
        requireFields($data, ['email', 'password']);

        $stmt = db()->prepare('SELECT id, name, email, password_hash, role, is_active FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([strtolower(trim($data['email']))]);
        $user = $stmt->fetch();

        if (!$user || !(bool)$user['is_active'] || !password_verify((string)$data['password'], (string)$user['password_hash'])) {
            fail('Invalid credentials', 401);
        }

        loginUser($user);
        logActivity((int)$user['id'], 'login', 'auth', 'User logged in');
        ok(['user' => user(), 'csrf_token' => csrfToken()], 'Login successful');
    }

    if ($action === 'register' && $method === 'POST') {
        $data = body();
        requireFields($data, ['name', 'email', 'password']);

        $name = trim((string)$data['name']);
        $email = strtolower(trim((string)$data['email']));
        $password = (string)$data['password'];

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            fail('Invalid email format', 422);
        }
        if (strlen($password) < 8) {
            fail('Password must be at least 8 characters', 422);
        }

        $exists = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $exists->execute([$email]);
        if ($exists->fetch()) {
            fail('Email already exists', 409);
        }

        $stmt = db()->prepare('INSERT INTO users (name, email, password_hash, role, phone) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([
            $name,
            $email,
            password_hash($password, PASSWORD_BCRYPT),
            'customer',
            $data['phone'] ?? null,
        ]);

        $id = (int)db()->lastInsertId();
        $userRow = ['id' => $id, 'name' => $name, 'email' => $email, 'role' => 'customer'];
        loginUser($userRow);
        logActivity($id, 'register', 'auth', 'Customer self-registered');
        ok(['user' => user(), 'csrf_token' => csrfToken()], 'Registration successful');
    }

    if ($action === 'logout' && in_array($method, ['POST', 'DELETE'], true)) {
        $current = user();
        if ($current) {
            logActivity((int)$current['id'], 'logout', 'auth', 'User logged out');
        }
        logoutUser();
        ok([], 'Logged out');
    }

    if ($action === 'me' && $method === 'GET') {
        $u = user();
        if (!$u) {
            fail('Unauthorized', 401);
        }
        ok(['user' => $u, 'csrf_token' => csrfToken()]);
    }

    fail('Route not found', 404);
} catch (Throwable $e) {
    fail(APP_DEBUG ? $e->getMessage() : 'Server error', 500);
}
