<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
startSecureSession();

$current = requireAuth(['admin', 'manager', 'worker']);
$method = requestMethod();
$data = body();

if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) && !verifyCsrf()) {
    fail('CSRF validation failed', 419);
}

try {
    if ($method === 'GET') {
        $productId = (int)query('product_id', 0);
        $sql = 'SELECT l.*, p.name as product_name, u.name as actor_name
                FROM inventory_logs l
                JOIN products p ON p.id=l.product_id
                LEFT JOIN users u ON u.id=l.created_by
                WHERE 1=1';
        $params = [];
        if ($productId > 0) {
            $sql .= ' AND l.product_id = ?';
            $params[] = $productId;
        }
        $sql .= ' ORDER BY l.id DESC LIMIT 500';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        ok(['logs' => $stmt->fetchAll()]);
    }

    if ($method === 'POST') {
        requireFields($data, ['product_id', 'action_type', 'quantity_change']);

        $productId = (int)$data['product_id'];
        $change = (int)$data['quantity_change'];

        db()->beginTransaction();

        $p = db()->prepare('SELECT stock_qty FROM products WHERE id=? FOR UPDATE');
        $p->execute([$productId]);
        $row = $p->fetch();
        if (!$row) {
            throw new RuntimeException('Product not found');
        }

        $oldQty = (int)$row['stock_qty'];
        $newQty = $oldQty + $change;
        if ($newQty < 0) {
            throw new RuntimeException('Resulting stock cannot be negative');
        }

        db()->prepare('UPDATE products SET stock_qty=? WHERE id=?')->execute([$newQty, $productId]);
        db()->prepare('INSERT INTO inventory_logs (product_id, action_type, quantity_change, previous_qty, new_qty, reference_type, reference_id, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([
                $productId,
                (string)$data['action_type'],
                $change,
                $oldQty,
                $newQty,
                $data['reference_type'] ?? 'manual',
                isset($data['reference_id']) ? (int)$data['reference_id'] : null,
                $data['notes'] ?? null,
                (int)$current['id'],
            ]);

        db()->commit();
        logActivity((int)$current['id'], 'inventory_adjustment', 'inventory', 'Adjusted product ID ' . $productId . ' by ' . $change);
        ok(['new_qty' => $newQty], 'Inventory updated');
    }

    fail('Method not allowed', 405);
} catch (Throwable $e) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }
    fail(APP_DEBUG ? $e->getMessage() : 'Server error', 500);
}
