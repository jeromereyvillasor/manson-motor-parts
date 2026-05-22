<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
startSecureSession();

$current = requireAuth(['admin']);
$method = requestMethod();
$data = body();

if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) && !verifyCsrf()) {
    fail('CSRF validation failed', 419);
}

try {
    if ($method === 'GET') {
        $role = query('role', '');
        $active = query('active', '1');
        $page = max(1, (int)query('page', 1));
        $perPage = min(100, max(5, (int)query('per_page', 20)));
        $offset = ($page - 1) * $perPage;
        $sql = 'SELECT id, name, email, role, phone, is_active, created_at FROM users WHERE role IN (\'admin\',\'manager\',\'worker\',\'customer\')';
        $params = [];
        if ($role !== '') {
            $sql .= ' AND role = ?';
            $params[] = $role;
        }
        if ($active === '1' || $active === '0') {
            $sql .= ' AND is_active = ?';
            $params[] = (int)$active;
        }
        $countSql = str_replace('SELECT id, name, email, role, phone, is_active, created_at', 'SELECT COUNT(*)', $sql);
        $countStmt = db()->prepare($countSql);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $sql .= ' ORDER BY id DESC LIMIT ? OFFSET ?';
        $stmt = db()->prepare($sql);
        $bindIndex = 1;
        foreach ($params as $param) {
            $stmt->bindValue($bindIndex++, $param);
        }
        $stmt->bindValue($bindIndex++, $perPage, PDO::PARAM_INT);
        $stmt->bindValue($bindIndex, $offset, PDO::PARAM_INT);
        $stmt->execute();
        ok([
            'users' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => (int)ceil($total / $perPage),
        ]);
    }

    if ($method === 'POST') {
        requireFields($data, ['name', 'email', 'password', 'role']);

        $stmt = db()->prepare('INSERT INTO users (name, email, password_hash, role, phone, is_active) VALUES (?, ?, ?, ?, ?, 1)');
        $stmt->execute([
            trim((string)$data['name']),
            strtolower(trim((string)$data['email'])),
            password_hash((string)$data['password'], PASSWORD_BCRYPT),
            (string)$data['role'],
            $data['phone'] ?? null,
        ]);

        logActivity((int)$current['id'], 'create_user', 'users', 'Created user ' . strtolower(trim((string)$data['email'])));
        ok(['id' => (int)db()->lastInsertId()], 'User created');
    }

    if (in_array($method, ['PUT', 'PATCH'], true)) {
        requireFields($data, ['id']);
        $id = (int)$data['id'];

        $stmt = db()->prepare('UPDATE users SET name = ?, email = ?, role = ?, phone = ?, is_active = ? WHERE id = ?');
        $stmt->execute([
            trim((string)($data['name'] ?? '')),
            strtolower(trim((string)($data['email'] ?? ''))),
            (string)($data['role'] ?? 'worker'),
            $data['phone'] ?? null,
            isset($data['is_active']) ? (int)(bool)$data['is_active'] : 1,
            $id,
        ]);

        if (!empty($data['password'])) {
            $p = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $p->execute([password_hash((string)$data['password'], PASSWORD_BCRYPT), $id]);
        }

        logActivity((int)$current['id'], 'update_user', 'users', 'Updated user ID ' . $id);
        ok([], 'User updated');
    }

    if ($method === 'DELETE') {
        requireFields($data, ['id']);
        $id = (int)$data['id'];

        if ($id === (int)$current['id']) {
            fail('Cannot delete currently logged in account', 422);
        }

        $stmt = db()->prepare('UPDATE users SET is_active = 0 WHERE id = ?');
        $stmt->execute([$id]);

        logActivity((int)$current['id'], 'archive_user', 'users', 'Archived user ID ' . $id);
        ok([], 'User archived');
    }

    fail('Method not allowed', 405);
} catch (Throwable $e) {
    logSystemError('admin_users', 'Admin users API failure', ['error' => $e->getMessage(), 'method' => $method]);
    fail(APP_DEBUG ? $e->getMessage() : 'Server error', 500);
}
