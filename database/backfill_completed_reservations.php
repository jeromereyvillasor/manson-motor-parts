<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

try {
    $pdo->beginTransaction();

    $stmt = $pdo->query("SELECT r.id, r.customer_id, r.total_amount, c.first_name, c.last_name
                         FROM reservations r
                         JOIN customers c ON c.id = r.customer_id
                         WHERE r.status = 'completed'");
    $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $created = 0;
    foreach ($reservations as $res) {
        $reservationId = (int)$res['id'];

        $existsStmt = $pdo->prepare("SELECT id FROM pos_transactions WHERE notes = ? LIMIT 1");
        $existsStmt->execute(['Reservation #' . $reservationId]);
        if ($existsStmt->fetch()) {
            continue;
        }

        $itemsStmt = $pdo->prepare("SELECT product_id, quantity, unit_price, subtotal FROM reservation_items WHERE reservation_id = ?");
        $itemsStmt->execute([$reservationId]);
        $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$items) {
            continue;
        }

        foreach ($items as $item) {
            $pStmt = $pdo->prepare('SELECT id, name, stock FROM products WHERE id = ? FOR UPDATE');
            $pStmt->execute([(int)$item['product_id']]);
            $product = $pStmt->fetch(PDO::FETCH_ASSOC);
            if (!$product) {
                throw new RuntimeException('Missing product for reservation #' . $reservationId);
            }
            if ((int)$product['stock'] < (int)$item['quantity']) {
                throw new RuntimeException('Insufficient stock for reservation #' . $reservationId . ', product ' . $product['name']);
            }
        }

        $txnStmt = $pdo->prepare("INSERT INTO pos_transactions (worker_id, customer_name, total_amount, discount_amount, amount_paid, change_due, payment_method, transaction_date, status, notes)
                                  VALUES (?, ?, ?, 0, ?, 0, 'reservation', NOW(), 'completed', ?)");
        $txnStmt->execute([
            1,
            trim(($res['first_name'] ?? '') . ' ' . ($res['last_name'] ?? '')),
            (float)$res['total_amount'],
            (float)$res['total_amount'],
            'Reservation #' . $reservationId,
        ]);
        $txnId = (int)$pdo->lastInsertId();

        $itemIns = $pdo->prepare('INSERT INTO pos_transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)');
        $stockUpd = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');

        foreach ($items as $item) {
            $itemIns->execute([$txnId, (int)$item['product_id'], (int)$item['quantity'], (float)$item['unit_price'], (float)$item['subtotal']]);
            $stockUpd->execute([(int)$item['quantity'], (int)$item['product_id']]);
        }

        $created++;
    }

    $pdo->commit();

    echo 'Backfill done. Created sales: ' . $created . PHP_EOL;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo 'Backfill failed: ' . $e->getMessage() . PHP_EOL;
}
