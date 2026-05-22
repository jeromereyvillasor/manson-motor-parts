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
        $group = query('group', '');
        if ($group !== '') {
            $stmt = db()->prepare('SELECT setting_key, setting_value, setting_group, updated_at FROM settings WHERE setting_group = ? ORDER BY setting_key ASC');
            $stmt->execute([$group]);
        } else {
            $stmt = db()->query('SELECT setting_key, setting_value, setting_group, updated_at FROM settings ORDER BY setting_group, setting_key ASC');
        }
        ok(['settings' => $stmt->fetchAll()]);
    }

    if (in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
        requireFields($data, ['setting_key']);

        $stmt = db()->prepare('INSERT INTO settings (setting_key, setting_value, setting_group, updated_by) VALUES (?, ?, ?, ?)
                               ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value), setting_group=VALUES(setting_group), updated_by=VALUES(updated_by)');
        $stmt->execute([
            (string)$data['setting_key'],
            $data['setting_value'] ?? null,
            $data['setting_group'] ?? 'general',
            (int)$current['id'],
        ]);

        logActivity((int)$current['id'], 'upsert_setting', 'settings', 'Updated setting ' . (string)$data['setting_key']);
        ok([], 'Setting saved');
    }

    fail('Method not allowed', 405);
} catch (Throwable $e) {
    fail(APP_DEBUG ? $e->getMessage() : 'Server error', 500);
}
