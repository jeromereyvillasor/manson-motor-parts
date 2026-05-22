<?php
header('Content-Type: application/json');
require_once '../config/db.php';

if (!checkSession() || $_SESSION['user_type'] !== 'customer') {
    sendJSON(['success' => false, 'message' => 'Customer login required'], 401);
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET') {
    if ($action === 'get') getCart();
    elseif ($action === 'count') getCartCount();
} elseif ($method === 'POST') {
    if ($action === 'add') addToCart();
    elseif ($action === 'update') updateCartItem();
    elseif ($action === 'remove') removeFromCart();
    elseif ($action === 'clear') clearCart();
}

function getCart() {
    global $pdo;
    try {
        $stmt = $pdo->prepare('
            SELECT ci.id, ci.quantity, ci.product_id,
                   p.name, p.price, p.stock, p.category, p.brand, p.image_url,
                   (p.price * ci.quantity) as subtotal
            FROM cart_items ci
            JOIN products p ON ci.product_id = p.id
            WHERE ci.customer_id = ?
            ORDER BY ci.created_at DESC
        ');
        $stmt->execute([$_SESSION['user_id']]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $total = array_sum(array_column($items, 'subtotal'));
        sendJSON(['success' => true, 'data' => $items, 'total' => $total, 'count' => count($items)]);
    } catch (Exception $e) {
        logSystemError('cart', 'Failed to load cart', ['error' => $e->getMessage(), 'user_id' => $_SESSION['user_id'] ?? null]);
        sendJSON(['success' => false, 'message' => 'Failed to load cart'], 500);
    }
}

function getCartCount() {
    global $pdo;
    try {
        $stmt = $pdo->prepare('SELECT SUM(quantity) as count FROM cart_items WHERE customer_id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        sendJSON(['success' => true, 'count' => (int)($row['count'] ?? 0)]);
    } catch (Exception $e) {
        logSystemError('cart', 'Failed to get cart count', ['error' => $e->getMessage(), 'user_id' => $_SESSION['user_id'] ?? null]);
        sendJSON(['success' => false, 'count' => 0], 500);
    }
}

function addToCart() {
    global $pdo;
    $data = json_decode(file_get_contents('php://input'), true);
    $productId = (int)($data['product_id'] ?? 0);
    $qty = max(1, (int)($data['quantity'] ?? 1));

    if (!$productId) sendJSON(['success' => false, 'message' => 'Product ID required'], 400);

    try {
        // Validate product
        $stmt = $pdo->prepare('SELECT id, name, stock FROM products WHERE id = ? AND is_active = 1');
        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$product) sendJSON(['success' => false, 'message' => 'Product not found'], 404);

        // Check current cart qty
        $existStmt = $pdo->prepare('SELECT id, quantity FROM cart_items WHERE customer_id = ? AND product_id = ?');
        $existStmt->execute([$_SESSION['user_id'], $productId]);
        $existing = $existStmt->fetch(PDO::FETCH_ASSOC);
        $newQty = ($existing ? $existing['quantity'] : 0) + $qty;

        if ($newQty > $product['stock']) {
            sendJSON(['success' => false, 'message' => "Only {$product['stock']} in stock"], 400);
        }

        if ($existing) {
            $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?')->execute([$newQty, $existing['id']]);
        } else {
            $pdo->prepare('INSERT INTO cart_items (customer_id,product_id,quantity) VALUES (?,?,?)')->execute([$_SESSION['user_id'], $productId, $qty]);
        }

        logActivity((int)$_SESSION['user_id'], 'add_to_cart', 'cart', 'Product ID ' . $productId . ' qty ' . $qty);
        sendJSON(['success' => true, 'message' => "{$product['name']} added to cart"]);
    } catch (Exception $e) {
        logSystemError('cart', 'Failed to add to cart', ['error' => $e->getMessage(), 'user_id' => $_SESSION['user_id'] ?? null, 'product_id' => $productId]);
        sendJSON(['success' => false, 'message' => 'Failed to add to cart: ' . $e->getMessage()], 500);
    }
}

function updateCartItem() {
    global $pdo;
    $data = json_decode(file_get_contents('php://input'), true);
    $productId = (int)($data['product_id'] ?? 0);
    $qty = (int)($data['quantity'] ?? 0);

    if (!$productId) sendJSON(['success' => false, 'message' => 'Product ID required'], 400);

    try {
        if ($qty <= 0) {
            $pdo->prepare('DELETE FROM cart_items WHERE customer_id=? AND product_id=?')->execute([$_SESSION['user_id'], $productId]);
            logActivity((int)$_SESSION['user_id'], 'remove_from_cart', 'cart', 'Product ID ' . $productId . ' removed via update');
            sendJSON(['success' => true, 'message' => 'Item removed from cart']);
        }
        // Validate stock
        $stmt = $pdo->prepare('SELECT stock FROM products WHERE id = ? AND is_active = 1');
        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$product) {
            sendJSON(['success' => false, 'message' => 'Product not found'], 404);
        }
        if ($qty > $product['stock']) {
            sendJSON(['success' => false, 'message' => "Only {$product['stock']} in stock"], 400);
        }
        $pdo->prepare('UPDATE cart_items SET quantity=? WHERE customer_id=? AND product_id=?')->execute([$qty, $_SESSION['user_id'], $productId]);
        logActivity((int)$_SESSION['user_id'], 'update_cart_item', 'cart', 'Product ID ' . $productId . ' qty ' . $qty);
        sendJSON(['success' => true, 'message' => 'Cart updated']);
    } catch (Exception $e) {
        logSystemError('cart', 'Failed to update cart', ['error' => $e->getMessage(), 'user_id' => $_SESSION['user_id'] ?? null, 'product_id' => $productId]);
        sendJSON(['success' => false, 'message' => 'Failed to update cart'], 500);
    }
}

function removeFromCart() {
    global $pdo;
    $data = json_decode(file_get_contents('php://input'), true);
    $productId = (int)($data['product_id'] ?? 0);
    if (!$productId) sendJSON(['success' => false, 'message' => 'Product ID required'], 400);
    try {
        $pdo->prepare('DELETE FROM cart_items WHERE customer_id=? AND product_id=?')->execute([$_SESSION['user_id'], $productId]);
        logActivity((int)$_SESSION['user_id'], 'remove_from_cart', 'cart', 'Product ID ' . $productId . ' removed');
        sendJSON(['success' => true, 'message' => 'Item removed']);
    } catch (Exception $e) {
        logSystemError('cart', 'Failed to remove cart item', ['error' => $e->getMessage(), 'user_id' => $_SESSION['user_id'] ?? null, 'product_id' => $productId]);
        sendJSON(['success' => false, 'message' => 'Failed to remove item'], 500);
    }
}

function clearCart() {
    global $pdo;
    try {
        $pdo->prepare('DELETE FROM cart_items WHERE customer_id=?')->execute([$_SESSION['user_id']]);
        logActivity((int)$_SESSION['user_id'], 'clear_cart', 'cart', 'Cleared customer cart');
        sendJSON(['success' => true, 'message' => 'Cart cleared']);
    } catch (Exception $e) {
        logSystemError('cart', 'Failed to clear cart', ['error' => $e->getMessage(), 'user_id' => $_SESSION['user_id'] ?? null]);
        sendJSON(['success' => false, 'message' => 'Failed to clear cart'], 500);
    }
}
?>
