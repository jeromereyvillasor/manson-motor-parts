<?php
header('Content-Type: application/json');
require_once '../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if (!checkSession()) {
    sendJSON(['success' => false, 'message' => 'Not logged in'], 401);
}

if (!in_array($_SESSION['user_type'], ['worker', 'admin', 'manager'])) {
    sendJSON(['success' => false, 'message' => 'Worker/Admin/Manager access required'], 403);
}

if ($method === 'GET') {
    if ($action === 'products') {
        getPosProducts();
    }
} elseif ($method === 'POST') {
    if ($action === 'checkout') {
        handleCheckout();
    } elseif ($action === 'get-total') {
        calculateTotal();
    }
}

function getPosProducts() {
    global $pdo;

    try {
        $category = $_GET['category'] ?? '';

        if ($category) {
            $stmt = $pdo->prepare('
                SELECT id, name, price, stock, category
                FROM products
                WHERE category = ? AND stock > 0 AND is_active = 1
                ORDER BY name ASC
            ');
            $stmt->execute([$category]);
        } else {
            $stmt = $pdo->prepare('
                SELECT id, name, price, stock, category
                FROM products
                WHERE stock > 0 AND is_active = 1
                ORDER BY name ASC
            ');
            $stmt->execute();
        }

        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        sendJSON(['success' => true, 'data' => $products]);
    } catch (Exception $e) {
        logSystemError('pos', 'Failed to fetch POS products', ['error' => $e->getMessage(), 'category' => $category ?? null]);
        sendJSON(['success' => false, 'message' => 'Failed to fetch products'], 500);
    }
}

function handleCheckout() {
    global $pdo;

    $data = json_decode(file_get_contents('php://input'), true);

    if (!isset($data['items']) || empty($data['items'])) {
        sendJSON(['success' => false, 'message' => 'No items in cart'], 400);
    }

    try {
        $pdo->beginTransaction();

        $total = 0;
        $orderItems = [];

        // Validate and calculate total
        foreach ($data['items'] as $item) {
            $productId = (int)($item['product_id'] ?? 0);
            $qty = (int)($item['quantity'] ?? 0);

            if ($productId <= 0 || $qty <= 0) {
                throw new Exception('Invalid product or quantity in cart');
            }

            $stmt = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id = ? AND is_active = 1');
            $stmt->execute([$productId]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$product) {
                throw new Exception('Product not found: ' . $productId);
            }

            if ($product['stock'] < $qty) {
                throw new Exception('Insufficient stock for product: ' . $productId);
            }

            $itemTotal = $product['price'] * $qty;
            $total += $itemTotal;
            $orderItems[] = [
                'product_id' => $productId,
                'product_name' => $product['name'] ?? ('Product #' . $productId),
                'quantity' => $qty,
                'previous_stock' => (int)$product['stock'],
                'price' => $product['price'],
                'subtotal' => $itemTotal
            ];
        }

        // Apply discount
        $discount   = max(0, (float)($data['discount_amount'] ?? 0));
        $finalTotal = max(0, $total - $discount);
        $amountPaid = (float)($data['amount_paid'] ?? $finalTotal);
        if (($data['payment_method'] ?? 'cash') === 'cash' && $amountPaid < $finalTotal) {
            throw new Exception('Amount paid is less than total');
        }
        $changeDue  = max(0, $amountPaid - $finalTotal);

        // Create order
        $stmt = $pdo->prepare('
            INSERT INTO pos_transactions
                (worker_id, customer_name, total_amount, discount_amount, amount_paid, change_due, payment_method, notes, transaction_date, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)
        ');
        $stmt->execute([
            $_SESSION['user_id'],
            $data['customer_name'] ?? 'Walk-in Customer',
            $finalTotal,
            $discount,
            $amountPaid,
            $changeDue,
            $data['payment_method'] ?? 'cash',
            $data['notes'] ?? '',
            'completed'
        ]);

        $orderId = $pdo->lastInsertId();

        // Insert order items and update stock
        foreach ($orderItems as $item) {
            $stmt = $pdo->prepare('
                INSERT INTO pos_transaction_items (transaction_id, product_id, quantity, unit_price, subtotal)
                VALUES (?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $orderId,
                $item['product_id'],
                $item['quantity'],
                $item['price'],
                $item['subtotal']
            ]);

            // Update product stock
            $stmt = $pdo->prepare('
                UPDATE products SET stock = stock - ? WHERE id = ?
            ');
            $stmt->execute([$item['quantity'], $item['product_id']]);

            $remainingStock = (int)$item['previous_stock'] - (int)$item['quantity'];
            if ($remainingStock > 0 && $remainingStock <= 10) {
                createNotification(
                    'low_stock',
                    'Low stock alert',
                    $item['product_name'] . ' is low on stock (' . $remainingStock . ' left).'
                );
            }
        }

        createNotification(
            'order',
            'New POS order',
            'Order #' . (int)$orderId . ' for ' . ($data['customer_name'] ?? 'Walk-in Customer') . ' total ₱' . number_format((float)$finalTotal, 2)
        );

        $pdo->commit();

        logActivity((int)$_SESSION['user_id'], 'pos_checkout', 'pos', 'Transaction ID ' . (int)$orderId . ' total ' . number_format((float)$finalTotal, 2, '.', ''));

        sendJSON([
            'success'      => true,
            'message'      => 'Transaction completed',
            'order_id'     => (int)$orderId,
            'total_amount' => $finalTotal,
            'change_due'   => $changeDue
        ]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        logSystemError('pos', 'Checkout failed', ['error' => $e->getMessage(), 'user_id' => $_SESSION['user_id'] ?? null]);
        sendJSON(['success' => false, 'message' => $e->getMessage()], 400);
    }
}

function calculateTotal() {
    global $pdo;

    $data = json_decode(file_get_contents('php://input'), true);

    if (!isset($data['items']) || empty($data['items'])) {
        sendJSON(['success' => true, 'total' => 0]);
    }

    try {
        $total = 0;

        foreach ($data['items'] as $item) {
            $stmt = $pdo->prepare('SELECT price FROM products WHERE id = ? AND is_active = 1');
            $stmt->execute([$item['product_id']]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($product) {
                $total += $product['price'] * $item['quantity'];
            }
        }

        sendJSON(['success' => true, 'total' => $total]);
    } catch (Exception $e) {
        logSystemError('pos', 'Failed to calculate total', ['error' => $e->getMessage(), 'user_id' => $_SESSION['user_id'] ?? null]);
        sendJSON(['success' => false, 'message' => 'Failed to calculate total'], 500);
    }
}
?>
