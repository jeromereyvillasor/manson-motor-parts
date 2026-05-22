<?php
header('Content-Type: application/json');
require_once '../config/db.php';

if (!checkSession()) {
    sendJSON(['success' => false, 'message' => 'Login required'], 401);
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET') {
    if ($action === 'my-reservations') getMyReservations();
    elseif ($action === 'all') getAllReservations();
    elseif ($action === 'single') getSingleReservation();
} elseif ($method === 'POST') {
    if ($action === 'create') createReservation();
    elseif ($action === 'update-status') updateReservationStatus();
    elseif ($action === 'cancel') cancelReservation();
}

function getMyReservations() {
    global $pdo;
    if ($_SESSION['user_type'] !== 'customer') {
        sendJSON(['success' => false, 'message' => 'Customer access only'], 403);
    }
    try {
        $stmt = $pdo->prepare('
            SELECT r.id, r.status, r.pickup_date, r.total_amount, r.notes, r.admin_notes, r.created_at,
                   COUNT(ri.id) as item_count
            FROM reservations r
            LEFT JOIN reservation_items ri ON r.id = ri.reservation_id
            WHERE r.customer_id = ?
            GROUP BY r.id
            ORDER BY r.created_at DESC
        ');
        $stmt->execute([$_SESSION['user_id']]);
        $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        sendJSON(['success' => true, 'data' => $reservations]);
    } catch (Exception $e) {
        logSystemError('reservations', 'Failed to fetch customer reservations', ['error' => $e->getMessage(), 'user_id' => $_SESSION['user_id'] ?? null]);
        sendJSON(['success' => false, 'message' => 'Failed to fetch reservations'], 500);
    }
}

function getAllReservations() {
    global $pdo;
    if (!in_array($_SESSION['user_type'], ['admin', 'manager', 'worker'])) {
        sendJSON(['success' => false, 'message' => 'Staff access only'], 403);
    }
    try {
        $status = $_GET['status'] ?? '';
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 15;
        $offset  = ($page - 1) * $perPage;

        $validStatuses = ['pending','approved','rejected','completed','cancelled'];
        $filterParams = [];
        $whereSQL = '';
        if ($status && in_array($status, $validStatuses)) {
            $whereSQL = 'WHERE r.status = ?';
            $filterParams[] = $status;
        }

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM reservations r $whereSQL");
        $countStmt->execute($filterParams);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $pdo->prepare("
            SELECT r.id, r.status, r.pickup_date, r.total_amount, r.notes, r.admin_notes, r.created_at,
                   c.first_name, c.last_name, c.email, c.phone,
                   COUNT(ri.id) as item_count
            FROM reservations r
            JOIN customers c ON r.customer_id = c.id
            LEFT JOIN reservation_items ri ON r.id = ri.reservation_id
            $whereSQL
            GROUP BY r.id
            ORDER BY r.created_at DESC
            LIMIT ? OFFSET ?
        ");
        foreach ($filterParams as $i => $val) { $stmt->bindValue($i + 1, $val); }
        $stmt->bindValue(count($filterParams) + 1, $perPage, PDO::PARAM_INT);
        $stmt->bindValue(count($filterParams) + 2, $offset, PDO::PARAM_INT);
        $stmt->execute();
        $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        sendJSON(['success' => true, 'data' => $reservations, 'total' => $total, 'page' => $page, 'total_pages' => (int)ceil($total/$perPage)]);
    } catch (Exception $e) {
        logSystemError('reservations', 'Failed to fetch all reservations', ['error' => $e->getMessage(), 'user_id' => $_SESSION['user_id'] ?? null]);
        sendJSON(['success' => false, 'message' => 'Failed to fetch reservations: ' . $e->getMessage()], 500);
    }
}

function getSingleReservation() {
    global $pdo;
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) sendJSON(['success' => false, 'message' => 'Reservation ID required'], 400);
    try {
        $stmt = $pdo->prepare('
            SELECT r.*, c.first_name, c.last_name, c.email, c.phone
            FROM reservations r
            JOIN customers c ON r.customer_id = c.id
            WHERE r.id = ?
        ');
        $stmt->execute([$id]);
        $reservation = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$reservation) sendJSON(['success' => false, 'message' => 'Reservation not found'], 404);

        // Check ownership (customers can only see their own)
        if ($_SESSION['user_type'] === 'customer' && $reservation['customer_id'] != $_SESSION['user_id']) {
            sendJSON(['success' => false, 'message' => 'Access denied'], 403);
        }

        // Get items
        $itemStmt = $pdo->prepare('
            SELECT ri.*, p.name as product_name, p.category, p.brand
            FROM reservation_items ri
            JOIN products p ON ri.product_id = p.id
            WHERE ri.reservation_id = ?
        ');
        $itemStmt->execute([$id]);
        $reservation['items'] = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

        sendJSON(['success' => true, 'data' => $reservation]);
    } catch (Exception $e) {
        logSystemError('reservations', 'Failed to fetch reservation detail', ['error' => $e->getMessage(), 'reservation_id' => $id]);
        sendJSON(['success' => false, 'message' => 'Failed to fetch reservation'], 500);
    }
}

function createReservation() {
    global $pdo;
    if ($_SESSION['user_type'] !== 'customer') {
        sendJSON(['success' => false, 'message' => 'Customer account required'], 403);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    if (empty($data['items'])) {
        sendJSON(['success' => false, 'message' => 'No items selected'], 400);
    }

    try {
        $pdo->beginTransaction();

        $total = 0;
        $validatedItems = [];

        foreach ($data['items'] as $item) {
            $productId = (int)$item['product_id'];
            $qty = max(1, (int)($item['quantity'] ?? 1));

            $stmt = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id = ? AND is_active = 1 FOR UPDATE');
            $stmt->execute([$productId]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$product) throw new Exception("Product ID $productId not found");
            if ($product['stock'] < $qty) {
                throw new Exception("Insufficient stock for {$product['name']}. Only {$product['stock']} left in stock.");
            }

            $subtotal = $product['price'] * $qty;
            $total += $subtotal;
            $validatedItems[] = ['product_id' => $productId, 'quantity' => $qty, 'unit_price' => $product['price'], 'subtotal' => $subtotal, 'stock_before' => (int)$product['stock']];
        }

        // Create reservation
        $stmt = $pdo->prepare('INSERT INTO reservations (customer_id, pickup_date, total_amount, notes) VALUES (?,?,?,?)');
        $stmt->execute([$_SESSION['user_id'], $data['pickup_date'] ?? null, $total, $data['notes'] ?? '']);
        $reservationId = (int)$pdo->lastInsertId();

        // Insert items and immediately deduct stock (hold for reservation)
        $itemStmt = $pdo->prepare('INSERT INTO reservation_items (reservation_id,product_id,quantity,unit_price,subtotal) VALUES (?,?,?,?,?)');
        $stockDeductStmt = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
        $invLogStmt = $pdo->prepare('INSERT INTO inventory_logs (product_id, action_type, quantity_change, previous_qty, new_qty, reference_type, reference_id, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');

        foreach ($validatedItems as $item) {
            $itemStmt->execute([$reservationId, $item['product_id'], $item['quantity'], $item['unit_price'], $item['subtotal']]);
            // Deduct stock immediately so no one else can reserve/buy it
            $stockDeductStmt->execute([$item['quantity'], $item['product_id']]);
            // Log the stock hold
            $invLogStmt->execute([
                $item['product_id'], 'reservation_hold', -$item['quantity'],
                $item['stock_before'], $item['stock_before'] - $item['quantity'],
                'reservation', $reservationId,
                'Stock held for Reservation #' . $reservationId,
                (int)$_SESSION['user_id']
            ]);
        }

        // Clear cart after reservation
        $pdo->prepare('DELETE FROM cart_items WHERE customer_id = ?')->execute([$_SESSION['user_id']]);

        $pdo->commit();

        createNotification(
            'reservation',
            'New reservation request',
            'Reservation #' . $reservationId . ' submitted by ' . ($_SESSION['user_name'] ?? ('Customer #' . (int)$_SESSION['user_id'])) . ' total ₱' . number_format((float)$total, 2)
        );

        logActivity((int)$_SESSION['user_id'], 'create_reservation', 'reservations', 'Reservation ID ' . $reservationId);
        sendJSON(['success' => true, 'message' => 'Reservation submitted successfully!', 'reservation_id' => $reservationId, 'total' => $total]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        logSystemError('reservations', 'Reservation creation failed', ['error' => $e->getMessage(), 'user_id' => $_SESSION['user_id'] ?? null]);
        sendJSON(['success' => false, 'message' => $e->getMessage()], 400);
    }
}

function updateReservationStatus() {
    global $pdo;
    if (!in_array($_SESSION['user_type'], ['admin', 'manager'])) {
        sendJSON(['success' => false, 'message' => 'Admin/Manager access required'], 403);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    if (!isset($data['id'], $data['status'])) {
        sendJSON(['success' => false, 'message' => 'ID and status required'], 400);
    }

    $validStatuses = ['pending', 'approved', 'rejected', 'completed', 'cancelled'];
    if (!in_array($data['status'], $validStatuses)) {
        sendJSON(['success' => false, 'message' => 'Invalid status'], 400);
    }

    try {
        $reservationId = (int)$data['id'];
        $newStatus = $data['status'];
        $adminNotes = $data['admin_notes'] ?? '';

        $pdo->beginTransaction();

        $resStmt = $pdo->prepare('SELECT r.*, c.first_name, c.last_name FROM reservations r JOIN customers c ON r.customer_id = c.id WHERE r.id = ? FOR UPDATE');
        $resStmt->execute([$reservationId]);
        $reservation = $resStmt->fetch(PDO::FETCH_ASSOC);

        if (!$reservation) {
            throw new Exception('Reservation not found');
        }

        $itemsStmt = $pdo->prepare('SELECT product_id, quantity, unit_price, subtotal FROM reservation_items WHERE reservation_id = ?');
        $itemsStmt->execute([$reservationId]);
        $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

        // Stock was already deducted when the reservation was created (pending).
        // On 'completed': just record the POS transaction (no more stock deduction).
        // On 'rejected' or 'cancelled': restore the stock that was held.
        $prevStatus = $reservation['status'];

        if ($newStatus === 'completed' && $prevStatus !== 'completed') {
            if (empty($items)) {
                throw new Exception('Cannot complete reservation without items');
            }

            $existingSaleStmt = $pdo->prepare('SELECT id FROM pos_transactions WHERE notes = ? LIMIT 1');
            $existingSaleStmt->execute(['Reservation #' . $reservationId]);
            $existingSale = $existingSaleStmt->fetch(PDO::FETCH_ASSOC);

            if (!$existingSale) {
                $txnStmt = $pdo->prepare('INSERT INTO pos_transactions (worker_id, customer_name, total_amount, discount_amount, amount_paid, change_due, payment_method, transaction_date, status, notes) VALUES (?, ?, ?, 0, ?, 0, ?, NOW(), ?, ?)');
                $txnStmt->execute([
                    (int)$_SESSION['user_id'],
                    trim($reservation['first_name'] . ' ' . $reservation['last_name']),
                    (float)$reservation['total_amount'],
                    (float)$reservation['total_amount'],
                    'reservation',
                    'completed',
                    'Reservation #' . $reservationId,
                ]);
                $transactionId = (int)$pdo->lastInsertId();

                $insertItemStmt = $pdo->prepare('INSERT INTO pos_transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)');
                foreach ($items as $item) {
                    $insertItemStmt->execute([
                        $transactionId,
                        (int)$item['product_id'],
                        (int)$item['quantity'],
                        (float)$item['unit_price'],
                        (float)$item['subtotal'],
                    ]);
                }
            }
        }

        // Restore stock if reservation is rejected or cancelled (and was not already restored)
        if (in_array($newStatus, ['rejected', 'cancelled']) && !in_array($prevStatus, ['rejected', 'cancelled', 'completed'])) {
            $restoreStmt = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
            $invLogStmt  = $pdo->prepare('INSERT INTO inventory_logs (product_id, action_type, quantity_change, previous_qty, new_qty, reference_type, reference_id, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            foreach ($items as $item) {
                $curStmt = $pdo->prepare('SELECT stock FROM products WHERE id = ?');
                $curStmt->execute([(int)$item['product_id']]);
                $curStock = (int)$curStmt->fetchColumn();
                $restoreStmt->execute([(int)$item['quantity'], (int)$item['product_id']]);
                $invLogStmt->execute([
                    (int)$item['product_id'], 'reservation_release', (int)$item['quantity'],
                    $curStock, $curStock + (int)$item['quantity'],
                    'reservation', $reservationId,
                    'Stock released: Reservation #' . $reservationId . ' ' . $newStatus,
                    (int)$_SESSION['user_id']
                ]);
            }
        }

        $stmt = $pdo->prepare('UPDATE reservations SET status=?, admin_notes=? WHERE id=?');
        $stmt->execute([$newStatus, $adminNotes, $reservationId]);

        $pdo->commit();

        createNotification(
            'reservation',
            'Reservation updated',
            'Reservation #' . $reservationId . ' status changed to ' . $newStatus
        );

        logActivity((int)$_SESSION['user_id'], 'update_reservation_status', 'reservations', 'Reservation ID ' . $reservationId . ' -> ' . $newStatus);
        sendJSON(['success' => true, 'message' => 'Reservation status updated to ' . $data['status']]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        logSystemError('reservations', 'Failed to update reservation status', ['error' => $e->getMessage(), 'reservation_id' => $data['id'] ?? null, 'status' => $data['status'] ?? null]);
        sendJSON(['success' => false, 'message' => 'Failed to update reservation'], 500);
    }
}

function cancelReservation() {
    global $pdo;
    $data = json_decode(file_get_contents('php://input'), true);
    $id = (int)($data['id'] ?? 0);
    if (!$id) sendJSON(['success' => false, 'message' => 'Reservation ID required'], 400);

    try {
        $pdo->beginTransaction();

        // Fetch reservation first to check current status
        if ($_SESSION['user_type'] === 'customer') {
            $checkStmt = $pdo->prepare("SELECT status FROM reservations WHERE id=? AND customer_id=? AND status='pending' FOR UPDATE");
            $checkStmt->execute([$id, $_SESSION['user_id']]);
        } else {
            $checkStmt = $pdo->prepare('SELECT status FROM reservations WHERE id=? FOR UPDATE');
            $checkStmt->execute([$id]);
        }
        $reservation = $checkStmt->fetch(PDO::FETCH_ASSOC);
        if (!$reservation) {
            $pdo->rollBack();
            sendJSON(['success' => false, 'message' => 'Cannot cancel this reservation'], 400);
        }

        $prevStatus = $reservation['status'];

        // Restore stock if it was held (pending or approved) and not already restored
        if (!in_array($prevStatus, ['cancelled', 'rejected', 'completed'])) {
            $itemsStmt = $pdo->prepare('SELECT product_id, quantity FROM reservation_items WHERE reservation_id = ?');
            $itemsStmt->execute([$id]);
            $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

            $restoreStmt = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
            $invLogStmt  = $pdo->prepare('INSERT INTO inventory_logs (product_id, action_type, quantity_change, previous_qty, new_qty, reference_type, reference_id, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            foreach ($items as $item) {
                $curStmt = $pdo->prepare('SELECT stock FROM products WHERE id = ?');
                $curStmt->execute([(int)$item['product_id']]);
                $curStock = (int)$curStmt->fetchColumn();
                $restoreStmt->execute([(int)$item['quantity'], (int)$item['product_id']]);
                $invLogStmt->execute([
                    (int)$item['product_id'], 'reservation_release', (int)$item['quantity'],
                    $curStock, $curStock + (int)$item['quantity'],
                    'reservation', $id,
                    'Stock released: Reservation #' . $id . ' cancelled',
                    (int)$_SESSION['user_id']
                ]);
            }
        }

        // Update reservation status
        if ($_SESSION['user_type'] === 'customer') {
            $stmt = $pdo->prepare("UPDATE reservations SET status='cancelled' WHERE id=? AND customer_id=? AND status='pending'");
            $stmt->execute([$id, $_SESSION['user_id']]);
        } else {
            $stmt = $pdo->prepare("UPDATE reservations SET status='cancelled' WHERE id=?");
            $stmt->execute([$id]);
        }
        if ($stmt->rowCount() === 0) {
            $pdo->rollBack();
            sendJSON(['success' => false, 'message' => 'Cannot cancel this reservation'], 400);
        }

        $pdo->commit();
        logActivity((int)$_SESSION['user_id'], 'cancel_reservation', 'reservations', 'Reservation ID ' . $id . ' cancelled');
        sendJSON(['success' => true, 'message' => 'Reservation cancelled']);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        logSystemError('reservations', 'Failed to cancel reservation', ['error' => $e->getMessage(), 'reservation_id' => $id]);
        sendJSON(['success' => false, 'message' => 'Failed to cancel reservation'], 500);
    }
}
?>
