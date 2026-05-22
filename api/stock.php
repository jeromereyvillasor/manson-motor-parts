<?php
declare(strict_types=1);
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

function jsonOut(bool $success, string $message, array $data = [], int $code = 200): void {
    http_response_code($code);
    echo json_encode(['success' => $success, 'message' => $message, 'data' => $data]);
    exit;
}

if (!checkSession() || !in_array($_SESSION['user_type'], ['admin', 'manager'])) {
    jsonOut(false, 'Unauthorized', [], 401);
}

// Auto-create inventory_logs if it doesn't exist
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS inventory_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        action_type ENUM('stock_in','stock_out','adjustment','sale_deduction','reservation_hold','reservation_release') NOT NULL,
        quantity_change INT NOT NULL,
        previous_qty INT NOT NULL DEFAULT 0,
        new_qty INT NOT NULL DEFAULT 0,
        reference_type VARCHAR(50) NULL,
        reference_id INT NULL,
        notes TEXT NULL,
        created_by INT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_inv_product (product_id),
        INDEX idx_inv_created (created_at)
    )");
} catch (Throwable $e) { /* ignore */ }

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// GET /api/stock.php?action=logs[&product_id=N]
if ($method === 'GET' && $action === 'logs') {
    try {
        $productId = (int)($_GET['product_id'] ?? 0);
        $sql = 'SELECT l.*, p.name AS product_name, u.name AS actor_name
                FROM inventory_logs l
                JOIN products p ON p.id = l.product_id
                LEFT JOIN users u ON u.id = l.created_by
                WHERE 1=1';
        $params = [];
        if ($productId > 0) {
            $sql .= ' AND l.product_id = ?';
            $params[] = $productId;
        }
        $sql .= ' ORDER BY l.id DESC LIMIT 500';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        jsonOut(true, 'OK', ['logs' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    } catch (Throwable $e) {
        jsonOut(true, 'OK', ['logs' => []]);
    }
}

// POST /api/stock.php?action=adjust
if ($method === 'POST' && $action === 'adjust') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $productId  = (int)($body['product_id'] ?? 0);
    $actionType = trim((string)($body['action_type'] ?? ''));
    $change     = (int)($body['quantity_change'] ?? 0);
    $notes      = isset($body['notes']) ? trim((string)$body['notes']) : null;
    $customDate = isset($body['custom_date']) && $body['custom_date'] !== '' ? trim((string)$body['custom_date']) : null;

    $allowed = ['stock_in', 'stock_out', 'adjustment'];
    if ($productId <= 0 || !in_array($actionType, $allowed, true) || $change === 0) {
        jsonOut(false, 'Invalid payload', [], 422);
    }

    try {
        $pdo->beginTransaction();

        $p = $pdo->prepare('SELECT stock FROM products WHERE id = ?');
        $p->execute([$productId]);
        $row = $p->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            $pdo->rollBack();
            jsonOut(false, 'Product not found', [], 404);
        }

        $oldQty = (int)$row['stock'];
        $newQty = $oldQty + $change;
        if ($newQty < 0) {
            $pdo->rollBack();
            jsonOut(false, 'Stock cannot go below zero (current: ' . $oldQty . ')', [], 422);
        }

        $pdo->prepare('UPDATE products SET stock = ? WHERE id = ?')->execute([$newQty, $productId]);
        if ($customDate) {
            $pdo->prepare(
                'INSERT INTO inventory_logs
                 (product_id, action_type, quantity_change, previous_qty, new_qty, reference_type, notes, created_by, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $productId, $actionType, $change, $oldQty, $newQty,
                'manual', $notes ?: null, (int)$_SESSION['user_id'], $customDate,
            ]);
        } else {
            $pdo->prepare(
                'INSERT INTO inventory_logs
                 (product_id, action_type, quantity_change, previous_qty, new_qty, reference_type, notes, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $productId, $actionType, $change, $oldQty, $newQty,
                'manual', $notes ?: null, (int)$_SESSION['user_id'],
            ]);
        }

        $pdo->commit();

        logActivity((int)$_SESSION['user_id'], 'stock_' . $actionType, 'inventory',
            "Product ID {$productId}: {$oldQty} → {$newQty} (change: {$change})");

        jsonOut(true, 'Stock updated', ['new_qty' => $newQty]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        jsonOut(false, 'Server error: ' . $e->getMessage(), [], 500);
    }
}

// POST /api/stock.php?action=edit
if ($method === 'POST' && $action === 'edit') {
    $body       = json_decode(file_get_contents('php://input'), true) ?? [];
    $id         = (int)($body['id'] ?? 0);
    $actionType = trim((string)($body['action_type'] ?? ''));
    $change     = (int)($body['quantity_change'] ?? 0);
    $notes      = isset($body['notes']) ? trim((string)$body['notes']) : null;
    $customDate = isset($body['custom_date']) && $body['custom_date'] !== '' ? trim((string)$body['custom_date']) : null;

    $allowed = ['stock_in', 'stock_out', 'adjustment'];
    if ($id <= 0 || !in_array($actionType, $allowed, true) || $change === 0) {
        jsonOut(false, 'Invalid payload', [], 422);
    }

    try {
        $fields = 'action_type = ?, quantity_change = ?, notes = ?';
        $params = [$actionType, $change, $notes ?: null];
        if ($customDate) {
            $fields .= ', created_at = ?';
            $params[] = $customDate;
        }
        $params[] = $id;
        $pdo->prepare("UPDATE inventory_logs SET {$fields} WHERE id = ?")->execute($params);
        logActivity((int)$_SESSION['user_id'], 'stock_edit', 'inventory', "Log ID {$id} edited");
        jsonOut(true, 'Record updated');
    } catch (Throwable $e) {
        jsonOut(false, 'Server error: ' . $e->getMessage(), [], 500);
    }
}

// POST /api/stock.php?action=delete
if ($method === 'POST' && $action === 'delete') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $id   = (int)($body['id'] ?? 0);
    if ($id <= 0) jsonOut(false, 'Invalid ID', [], 422);

    try {
        $pdo->prepare('DELETE FROM inventory_logs WHERE id = ?')->execute([$id]);
        logActivity((int)$_SESSION['user_id'], 'stock_delete', 'inventory', "Log ID {$id} deleted");
        jsonOut(true, 'Record deleted');
    } catch (Throwable $e) {
        jsonOut(false, 'Server error: ' . $e->getMessage(), [], 500);
    }
}

jsonOut(false, 'Route not found', [], 404);
