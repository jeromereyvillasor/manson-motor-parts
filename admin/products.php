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
        $search = trim((string)query('search', ''));
        $categoryId = (int)query('category_id', 0);

        $sql = 'SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id WHERE 1=1';
        $params = [];

        if ($search !== '') {
            $sql .= ' AND (p.name LIKE ? OR p.sku LIKE ? OR p.brand LIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }
        if ($categoryId > 0) {
            $sql .= ' AND p.category_id = ?';
            $params[] = $categoryId;
        }

        $sql .= ' ORDER BY p.id DESC';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        ok(['products' => $stmt->fetchAll()]);
    }

    if ($method === 'POST') {
        requireFields($data, ['category_id', 'sku', 'name', 'price']);

        $imagePath = null;
        if (!empty($data['image_base64'])) {
            $fileName = 'prod_' . time() . '_' . bin2hex(random_bytes(4)) . '.png';
            $target = UPLOAD_DIR . '/' . $fileName;
            file_put_contents($target, base64_decode((string)$data['image_base64']));
            $imagePath = 'uploads/products/' . $fileName;
        }

        $stmt = db()->prepare('INSERT INTO products (category_id, sku, name, description, brand, condition_type, cost, price, stock_qty, reorder_level, image_path, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            (int)$data['category_id'],
            trim((string)$data['sku']),
            trim((string)$data['name']),
            $data['description'] ?? null,
            $data['brand'] ?? null,
            $data['condition_type'] ?? 'new',
            (float)($data['cost'] ?? 0),
            (float)$data['price'],
            (int)($data['stock_qty'] ?? 0),
            (int)($data['reorder_level'] ?? 10),
            $imagePath,
            isset($data['is_active']) ? (int)(bool)$data['is_active'] : 1,
        ]);

        $id = (int)db()->lastInsertId();
        logActivity((int)$current['id'], 'create_product', 'products', 'Created product ID ' . $id);
        ok(['id' => $id], 'Product created');
    }

    if (in_array($method, ['PUT', 'PATCH'], true)) {
        requireFields($data, ['id']);
        $id = (int)$data['id'];

        $stmt = db()->prepare('UPDATE products SET category_id=?, sku=?, name=?, description=?, brand=?, condition_type=?, cost=?, price=?, stock_qty=?, reorder_level=?, is_active=? WHERE id=?');
        $stmt->execute([
            (int)$data['category_id'],
            trim((string)$data['sku']),
            trim((string)$data['name']),
            $data['description'] ?? null,
            $data['brand'] ?? null,
            $data['condition_type'] ?? 'new',
            (float)($data['cost'] ?? 0),
            (float)$data['price'],
            (int)($data['stock_qty'] ?? 0),
            (int)($data['reorder_level'] ?? 10),
            isset($data['is_active']) ? (int)(bool)$data['is_active'] : 1,
            $id,
        ]);

        logActivity((int)$current['id'], 'update_product', 'products', 'Updated product ID ' . $id);
        ok([], 'Product updated');
    }

    if ($method === 'DELETE') {
        requireFields($data, ['id']);
        $id = (int)$data['id'];
        db()->prepare('UPDATE products SET is_active = 0 WHERE id = ?')->execute([$id]);
        logActivity((int)$current['id'], 'archive_product', 'products', 'Archived product ID ' . $id);
        ok([], 'Product archived');
    }

    fail('Method not allowed', 405);
} catch (Throwable $e) {
    logSystemError('admin_products', 'Admin products API failure', ['error' => $e->getMessage(), 'method' => $method]);
    fail(APP_DEBUG ? $e->getMessage() : 'Server error', 500);
}
