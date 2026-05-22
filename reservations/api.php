<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
startSecureSession();

$method = requestMethod();
$action = query('action', 'list');
$current = requireAuth(['admin', 'manager', 'worker', 'customer']);
$data = body();

if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) && !verifyCsrf()) {
    fail('CSRF validation failed', 419);
}

function genReservationCode(): string
{
    return 'RES-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

try {
    if ($method === 'GET' && $action === 'list') {
        if ($current['role'] === 'customer') {
            $stmt = db()->prepare('SELECT * FROM reservations WHERE customer_id = ? ORDER BY id DESC');
            $stmt->execute([(int)$current['id']]);
        } else {
            $stmt = db()->query('SELECT r.*, u.name as customer_name FROM reservations r JOIN users u ON u.id=r.customer_id ORDER BY r.id DESC');
        }
        ok(['reservations' => $stmt->fetchAll()]);
    }

    if ($method === 'POST' && $action === 'create') {
        if ($current['role'] !== 'customer') {
            fail('Customer only endpoint', 403);
        }

        requireFields($data, ['items']);
        $items = $data['items'];
        if (!is_array($items) || count($items) === 0) {
            fail('Reservation items required', 422);
        }

        db()->beginTransaction();
        $total = 0.0;

        $code = genReservationCode();
        $ins = db()->prepare('INSERT INTO reservations (reservation_code, customer_id, status, pickup_date, expires_at, total_amount, notes) VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 3 DAY), 0, ?)');
        $ins->execute([$code, (int)$current['id'], 'pending', $data['pickup_date'] ?? null, $data['notes'] ?? null]);
        $reservationId = (int)db()->lastInsertId();

        foreach ($items as $item) {
            $productId = (int)($item['product_id'] ?? 0);
            $qty = max(1, (int)($item['quantity'] ?? 1));

            $p = db()->prepare('SELECT id, price, stock_qty, name FROM products WHERE id=? FOR UPDATE');
            $p->execute([$productId]);
            $product = $p->fetch();
            if (!$product) {
                throw new RuntimeException('Product not found: ' . $productId);
            }
            if ((int)$product['stock_qty'] < $qty) {
                throw new RuntimeException('Insufficient stock for ' . $product['name']);
            }

            $subtotal = (float)$product['price'] * $qty;
            $total += $subtotal;

            $ri = db()->prepare('INSERT INTO reservation_items (reservation_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)');
            $ri->execute([$reservationId, $productId, $qty, (float)$product['price'], $subtotal]);
        }

        db()->prepare('UPDATE reservations SET total_amount=? WHERE id=?')->execute([$total, $reservationId]);
        db()->commit();

        logActivity((int)$current['id'], 'create_reservation', 'reservations', 'Reservation ID ' . $reservationId);
        ok(['reservation_id' => $reservationId, 'reservation_code' => $code], 'Reservation submitted');
    }

    if ($method === 'POST' && $action === 'status') {
        requireAuth(['admin', 'manager']);
        requireFields($data, ['id', 'status']);

        $id = (int)$data['id'];
        $status = (string)$data['status'];
        $allowed = ['pending', 'approved', 'rejected', 'claimed', 'expired', 'cancelled'];
        if (!in_array($status, $allowed, true)) {
            fail('Invalid status', 422);
        }

        $stmt = db()->prepare('UPDATE reservations SET status=?, admin_notes=?, approved_by=?, approved_at=NOW() WHERE id=?');
        $stmt->execute([$status, $data['admin_notes'] ?? null, (int)$current['id'], $id]);

        logActivity((int)$current['id'], 'update_reservation_status', 'reservations', 'Reservation ID ' . $id . ' -> ' . $status);
        ok([], 'Reservation status updated');
    }

    fail('Route not found', 404);
} catch (Throwable $e) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }
    fail(APP_DEBUG ? $e->getMessage() : 'Server error', 500);
}
