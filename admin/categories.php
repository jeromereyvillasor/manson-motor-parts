<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
startSecureSession();

$current = requireAuth(['admin', 'manager']);
$method = requestMethod();
$data = body();

if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) && !verifyCsrf()) {
    fail('CSRF validation failed', 419);
}

try {
    if ($method === 'GET') {
        $active = query('active', '1');
        if ($active === 'all') {
            $stmt = db()->query('SELECT * FROM categories ORDER BY name ASC');
        } else {
            $stmt = db()->prepare('SELECT * FROM categories WHERE is_active = ? ORDER BY name ASC');
            $stmt->execute([(int)($active === '0' ? 0 : 1)]);
        }
        ok(['categories' => $stmt->fetchAll()]);
    }

    if ($method === 'POST') {
        requireFields($data, ['name']);
        $stmt = db()->prepare('INSERT INTO categories (name, description, is_active) VALUES (?, ?, ?)');
        $stmt->execute([
            trim((string)$data['name']),
            $data['description'] ?? null,
            isset($data['is_active']) ? (int)(bool)$data['is_active'] : 1,
        ]);
        logActivity((int)$current['id'], 'create_category', 'categories', 'Created category');
        ok(['id' => (int)db()->lastInsertId()], 'Category created');
    }

    if (in_array($method, ['PUT', 'PATCH'], true)) {
        requireFields($data, ['id', 'name']);
        $stmt = db()->prepare('UPDATE categories SET name=?, description=?, is_active=? WHERE id=?');
        $stmt->execute([
            trim((string)$data['name']),
            $data['description'] ?? null,
            isset($data['is_active']) ? (int)(bool)$data['is_active'] : 1,
            (int)$data['id'],
        ]);
        logActivity((int)$current['id'], 'update_category', 'categories', 'Updated category ID ' . (int)$data['id']);
        ok([], 'Category updated');
    }

    if ($method === 'DELETE') {
        requireFields($data, ['id']);
        db()->prepare('UPDATE categories SET is_active = 0 WHERE id=?')->execute([(int)$data['id']]);
        logActivity((int)$current['id'], 'archive_category', 'categories', 'Archived category ID ' . (int)$data['id']);
        ok([], 'Category archived');
    }

    fail('Method not allowed', 405);
} catch (Throwable $e) {
    logSystemError('admin_categories', 'Admin categories API failure', ['error' => $e->getMessage(), 'method' => $method]);
    fail(APP_DEBUG ? $e->getMessage() : 'Server error', 500);
}
