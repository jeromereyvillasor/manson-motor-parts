<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
startSecureSession();

$current = requireAuth(['admin', 'manager', 'worker']);
$method = requestMethod();
$action = query('action', 'checkout');
$data = body();

if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) && !verifyCsrf()) {
    fail('CSRF validation failed', 419);
}

function genSaleCode(): string
{
    return 'SAL-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

function genInvoiceNo(): string
{
    return 'INV-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(2)));
}

try {
    if ($method === 'GET' && $action === 'logs') {
        $stmt = db()->query('SELECT s.id, s.sale_code, s.customer_name, s.net_amount, s.payment_method, s.sale_date, u.name as cashier_name FROM sales s JOIN users u ON u.id=s.cashier_id ORDER BY s.id DESC LIMIT 200');
        ok(['sales' => $stmt->fetchAll()]);
    }

    if ($method === 'POST' && $action === 'checkout') {
        requireFields($data, ['items', 'payment_method']);

        $items = $data['items'];
        if (!is_array($items) || count($items) === 0) {
            fail('No cart items', 422);
        }

        db()->beginTransaction();

        $gross = 0.0;
        $lineItems = [];
        foreach ($items as $item) {
            $productId = (int)($item['product_id'] ?? 0);
            $qty = (int)($item['quantity'] ?? 0);
            if ($productId <= 0 || $qty <= 0) {
                throw new RuntimeException('Invalid item payload');
            }

            $p = db()->prepare('SELECT id, name, cost, price, stock_qty FROM products WHERE id = ? FOR UPDATE');
            $p->execute([$productId]);
            $product = $p->fetch();
            if (!$product) {
                throw new RuntimeException('Product not found: ' . $productId);
            }
            if ((int)$product['stock_qty'] < $qty) {
                throw new RuntimeException('Insufficient stock: ' . $product['name']);
            }

            $subtotal = (float)$product['price'] * $qty;
            $gross += $subtotal;
            $lineItems[] = [
                'product_id' => $productId,
                'qty' => $qty,
                'cost' => (float)$product['cost'],
                'price' => (float)$product['price'],
                'subtotal' => $subtotal,
                'old_stock' => (int)$product['stock_qty'],
            ];
        }

        $discount = max(0, (float)($data['discount_amount'] ?? 0));
        $net = max(0, $gross - $discount);
        $paid = (float)($data['amount_paid'] ?? $net);

        if (($data['payment_method'] ?? 'cash') === 'cash' && $paid < $net) {
            throw new RuntimeException('Amount paid is less than total');
        }

        $change = max(0, $paid - $net);
        $saleCode = genSaleCode();

        $sale = db()->prepare('INSERT INTO sales (sale_code, cashier_id, customer_id, reservation_id, customer_name, sale_channel, payment_method, gross_amount, discount_amount, net_amount, amount_paid, change_due, notes, sale_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())');
        $sale->execute([
            $saleCode,
            (int)$current['id'],
            isset($data['customer_id']) ? (int)$data['customer_id'] : null,
            isset($data['reservation_id']) ? (int)$data['reservation_id'] : null,
            $data['customer_name'] ?? 'Walk-in Customer',
            $data['sale_channel'] ?? 'pos',
            $data['payment_method'],
            $gross,
            $discount,
            $net,
            $paid,
            $change,
            $data['notes'] ?? null,
        ]);

        $saleId = (int)db()->lastInsertId();

        $insItem = db()->prepare('INSERT INTO sale_items (sale_id, product_id, quantity, unit_cost, unit_price, subtotal) VALUES (?, ?, ?, ?, ?, ?)');
        $updStock = db()->prepare('UPDATE products SET stock_qty = stock_qty - ? WHERE id = ?');
        $logInv = db()->prepare('INSERT INTO inventory_logs (product_id, action_type, quantity_change, previous_qty, new_qty, reference_type, reference_id, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');

        foreach ($lineItems as $li) {
            $insItem->execute([$saleId, $li['product_id'], $li['qty'], $li['cost'], $li['price'], $li['subtotal']]);
            $updStock->execute([$li['qty'], $li['product_id']]);
            $logInv->execute([
                $li['product_id'],
                'sale_deduction',
                -$li['qty'],
                $li['old_stock'],
                $li['old_stock'] - $li['qty'],
                'sale',
                $saleId,
                'Auto deduction after POS sale',
                (int)$current['id'],
            ]);

            if (($li['old_stock'] - $li['qty']) <= 5) {
                db()->prepare('INSERT INTO notifications (user_id, type, title, message, is_read) VALUES (NULL, ?, ?, ?, 0)')
                    ->execute(['low_stock', 'Low stock alert', 'Product ID ' . $li['product_id'] . ' is low on stock.']);
            }
        }

        $invoiceNo = genInvoiceNo();
        db()->prepare('INSERT INTO invoices (sale_id, invoice_no) VALUES (?, ?)')->execute([$saleId, $invoiceNo]);

        db()->commit();
        logActivity((int)$current['id'], 'checkout', 'sales', 'Sale ID ' . $saleId);

        ok([
            'sale_id' => $saleId,
            'sale_code' => $saleCode,
            'invoice_no' => $invoiceNo,
            'gross_amount' => $gross,
            'net_amount' => $net,
            'change_due' => $change,
        ], 'Checkout successful');
    }

    fail('Route not found', 404);
} catch (Throwable $e) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }
    fail(APP_DEBUG ? $e->getMessage() : 'Server error', 500);
}
