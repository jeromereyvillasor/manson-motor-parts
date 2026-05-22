<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
startSecureSession();

$method = requestMethod();
if ($method !== 'GET') {
    fail('Method not allowed', 405);
}

try {
    $search = trim((string)query('search', ''));
    $categoryId = (int)query('category_id', 0);
    $onlyInStock = query('in_stock', '1') === '1';

    $sql = 'SELECT p.id, p.sku, p.name, p.description, p.brand, p.condition_type, p.price, p.stock_qty, p.reorder_level, p.image_path, c.name AS category_name
            FROM products p
            JOIN categories c ON c.id=p.category_id
            WHERE p.is_active = 1';
    $params = [];

    if ($onlyInStock) {
        $sql .= ' AND p.stock_qty > 0';
    }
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

    $sql .= ' ORDER BY p.name ASC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    ok(['products' => $stmt->fetchAll()]);
} catch (Throwable $e) {
    fail(APP_DEBUG ? $e->getMessage() : 'Server error', 500);
}
