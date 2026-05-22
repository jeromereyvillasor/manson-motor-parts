<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once '../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// GET requests are public (product browsing)
// POST/PUT/DELETE require admin session
if ($method !== 'GET') {
    if (!checkSession() || !in_array($_SESSION['user_type'], ['admin', 'manager'])) {
        sendJSON(['success' => false, 'message' => 'Admin/Manager access required'], 403);
    }
}

if ($method === 'GET') {
    if ($action === 'list') {
        getProducts();
    } elseif ($action === 'single') {
        getSingleProduct();
    } elseif ($action === 'categories') {
        getCategories();
    } elseif ($action === 'brands') {
        getBrands();
    }
} elseif ($method === 'POST') {
    if ($action === 'create') createProduct();
    elseif ($action === 'update') updateProduct();
    elseif ($action === 'delete') deleteProduct();
}

function getProducts() {
    global $pdo;
    try {
        $page      = max(1, (int)($_GET['page'] ?? 1));
        $perPage   = min(100, max(1, (int)($_GET['per_page'] ?? 12)));
        $search    = trim($_GET['search'] ?? '');
        $category  = trim($_GET['category'] ?? '');
        $brand     = trim($_GET['brand'] ?? '');
        $condition = trim($_GET['condition'] ?? '');
        $priceMin  = isset($_GET['price_min']) && $_GET['price_min'] !== '' ? (float)$_GET['price_min'] : null;
        $priceMax  = isset($_GET['price_max']) && $_GET['price_max'] !== '' ? (float)$_GET['price_max'] : null;
        $stock     = trim($_GET['stock'] ?? '');
        $sort      = $_GET['sort'] ?? 'newest';
        $includeOutOfStock = ($_GET['include_out_of_stock'] ?? '0') === '1';

        $where = ['p.is_active = 1'];
        $params = [];

        if ($search !== '') {
            $where[] = '(p.name LIKE ? OR p.description LIKE ? OR p.brand LIKE ?)';
            $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
        }
        if ($category !== '') {
            $where[] = 'LOWER(p.category) = LOWER(?)';
            $params[] = $category;
        }
        if ($brand !== '') {
            $where[] = 'LOWER(p.brand) = LOWER(?)';
            $params[] = $brand;
        }
        if ($condition !== '') {
            $where[] = 'p.condition_type = ?';
            $params[] = $condition;
        }
        if ($priceMin !== null) {
            $where[] = 'p.price >= ?';
            $params[] = $priceMin;
        }
        if ($priceMax !== null) {
            $where[] = 'p.price <= ?';
            $params[] = $priceMax;
        }
        if ($stock === 'in-stock') {
            $where[] = 'p.stock > 10';
        } elseif ($stock === 'low-stock') {
            $where[] = 'p.stock > 0 AND p.stock <= 10';
        } elseif ($stock === 'out-of-stock') {
            $where[] = 'p.stock = 0';
        } elseif (!$includeOutOfStock) {
            // default: exclude out of stock products
            $where[] = 'p.stock > 0';
        }

        $whereSQL = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $orderSQL = match($sort) {
            'price-low'  => 'p.price ASC',
            'price-high' => 'p.price DESC',
            'popular'    => 'p.stock DESC',
            'name-asc'   => 'p.name ASC',
            default      => 'p.created_at DESC'
        };

        // Fetch all matching products first (without pagination) to filter properly
        $dataSQL = "SELECT p.id, p.name, p.description, p.price, p.stock, p.category,
                           p.brand, p.condition_type, p.image_url, p.created_at
                    FROM products p $whereSQL ORDER BY $orderSQL";
        $dataStmt = $pdo->prepare($dataSQL);
        foreach ($params as $i => $val) {
            $dataStmt->bindValue($i + 1, $val);
        }
        $dataStmt->execute();
        $allProducts = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

        // Apply image fallback
        foreach ($allProducts as &$product) {
            if (trim((string)($product['image_url'] ?? '')) === '') {
                $product['image_url'] = designatedProductImageByName((string)($product['name'] ?? ''));
            }
        }
        unset($product);

        // Filter out products without images
        $allProducts = array_filter($allProducts, fn($p) => !empty(trim((string)($p['image_url'] ?? ''))));
        $allProducts = array_values($allProducts); // Re-index
        
        $filteredTotal = count($allProducts);
        $totalPages = (int)max(1, ceil($filteredTotal / $perPage));
        
        // Paginate in PHP
        $offset = ($page - 1) * $perPage;
        $products = array_slice($allProducts, $offset, $perPage);

        sendJSON([
            'success'      => true,
            'data'         => $products,
            'total'        => $filteredTotal,
            'page'         => $page,
            'per_page'     => $perPage,
            'total_pages'  => $totalPages
        ]);
    } catch (Exception $e) {
        sendJSON(['success' => false, 'message' => 'Failed to fetch products: ' . $e->getMessage()], 500);
    }
}

function getSingleProduct() {
    global $pdo;
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) sendJSON(['success' => false, 'message' => 'Product ID required'], 400);
    try {
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? AND is_active = 1');
        $stmt->execute([$id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($product) {
            if (trim((string)($product['image_url'] ?? '')) === '') {
                $product['image_url'] = designatedProductImageByName((string)($product['name'] ?? ''));
            }
            // Hide product if no image available
            if (empty(trim((string)($product['image_url'] ?? '')))) {
                sendJSON(['success' => false, 'message' => 'Product not found'], 404);
                return;
            }
            sendJSON(['success' => true, 'data' => $product]);
        }
        else sendJSON(['success' => false, 'message' => 'Product not found'], 404);
    } catch (Exception $e) {
        sendJSON(['success' => false, 'message' => 'Failed to fetch product'], 500);
    }
}

function getCategories() {
    global $pdo;
    try {
        // Get all active products with images
        $stmt = $pdo->query('SELECT id, name, category FROM products WHERE is_active = 1 AND category IS NOT NULL');
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Filter out products without images
        $filtered = array_filter($products, function($p) {
            $imageUrl = trim((string)($p['image_url'] ?? ''));
            if (empty($imageUrl)) {
                $imageUrl = designatedProductImageByName((string)($p['name'] ?? ''));
            }
            return !empty($imageUrl);
        });
        
        // Count by category
        $counts = [];
        foreach ($filtered as $p) {
            $cat = $p['category'];
            if (!isset($counts[$cat])) $counts[$cat] = 0;
            $counts[$cat]++;
        }
        
        $result = [];
        foreach ($counts as $cat => $count) {
            $result[] = ['category' => $cat, 'count' => $count];
        }
        usort($result, fn($a, $b) => strcmp($a['category'], $b['category']));
        
        sendJSON(['success' => true, 'data' => $result]);
    } catch (Exception $e) {
        sendJSON(['success' => false, 'message' => 'Failed to fetch categories'], 500);
    }
}

function getBrands() {
    global $pdo;
    try {
        // Get all active products with images
        $stmt = $pdo->query('SELECT id, name, brand FROM products WHERE is_active = 1 AND brand IS NOT NULL');
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Filter out products without images
        $filtered = array_filter($products, function($p) {
            $imageUrl = trim((string)($p['image_url'] ?? ''));
            if (empty($imageUrl)) {
                $imageUrl = designatedProductImageByName((string)($p['name'] ?? ''));
            }
            return !empty($imageUrl);
        });
        
        // Count by brand
        $counts = [];
        foreach ($filtered as $p) {
            $brand = $p['brand'];
            if (!isset($counts[$brand])) $counts[$brand] = 0;
            $counts[$brand]++;
        }
        
        $result = [];
        foreach ($counts as $brand => $count) {
            $result[] = ['brand' => $brand, 'count' => $count];
        }
        usort($result, fn($a, $b) => strcmp($a['brand'], $b['brand']));
        
        sendJSON(['success' => true, 'data' => $result]);
    } catch (Exception $e) {
        sendJSON(['success' => false, 'message' => 'Failed to fetch brands'], 500);
    }
}

function createProduct() {
    global $pdo;
    $data = json_decode(file_get_contents('php://input'), true);
    if (!isset($data['name'], $data['price'], $data['stock'])) {
        sendJSON(['success' => false, 'message' => 'name, price, stock are required'], 400);
    }

    $name = trim((string)$data['name']);
    if ($name === '' || (float)$data['price'] < 0 || (int)$data['stock'] < 0) {
        sendJSON(['success' => false, 'message' => 'Invalid product payload'], 422);
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO products (name,description,price,stock,category,brand,condition_type,image_url,is_active,deleted_at,archived_at)
                               VALUES (?,?,?,?,?,?,?,?,1,NULL,NULL)');
        $stmt->execute([
            $name,
            $data['description'] ?? '',
            (float)$data['price'],
            (int)$data['stock'],
            $data['category'] ?? 'Accessories',
            $data['brand'] ?? 'Generic',
            $data['condition_type'] ?? 'new',
            $data['image_url'] ?? ''
        ]);
        $newId = (int)$pdo->lastInsertId();

        $newStock = (int)$data['stock'];
        if ($newStock > 0 && $newStock <= 10) {
            notifyLowStockIfNeeded($name, $newStock);
        }

        if (checkSession()) {
            logActivity((int)$_SESSION['user_id'], 'create_product', 'products', 'Created product ID ' . $newId);
        }
        sendJSON(['success' => true, 'message' => 'Product created', 'id' => $newId]);
    } catch (Exception $e) {
        logSystemError('products', 'Failed to create product', ['error' => $e->getMessage(), 'payload' => $data]);
        sendJSON(['success' => false, 'message' => 'Failed to create product: ' . $e->getMessage()], 500);
    }
}

function updateProduct() {
    global $pdo;
    $data = json_decode(file_get_contents('php://input'), true);
    if (!isset($data['id'])) sendJSON(['success' => false, 'message' => 'Product ID required'], 400);

    $name = trim((string)($data['name'] ?? ''));
    if ($name === '' || (float)($data['price'] ?? 0) < 0 || (int)($data['stock'] ?? 0) < 0) {
        sendJSON(['success' => false, 'message' => 'Invalid product payload'], 422);
    }

    try {
        $existingStmt = $pdo->prepare('SELECT name, stock FROM products WHERE id = ? AND is_active = 1');
        $existingStmt->execute([(int)$data['id']]);
        $existing = $existingStmt->fetch(PDO::FETCH_ASSOC);
        if (!$existing) {
            sendJSON(['success' => false, 'message' => 'Product not found'], 404);
        }

        $oldStock = (int)$existing['stock'];
        $newStock = (int)$data['stock'];

        $stmt = $pdo->prepare('UPDATE products SET name=?,description=?,price=?,stock=?,category=?,brand=?,condition_type=?,image_url=? WHERE id=? AND is_active=1');
        $stmt->execute([
            $name,
            $data['description'] ?? '',
            (float)$data['price'],
            (int)$data['stock'],
            $data['category'] ?? 'Accessories',
            $data['brand'] ?? 'Generic',
            $data['condition_type'] ?? 'new',
            $data['image_url'] ?? '',
            (int)$data['id']
        ]);

        if ($newStock > 0 && $newStock <= 10 && $newStock !== $oldStock) {
            notifyLowStockIfNeeded($name, $newStock);
        }

        if (checkSession()) {
            logActivity((int)$_SESSION['user_id'], 'update_product', 'products', 'Updated product ID ' . (int)$data['id']);
        }
        sendJSON(['success' => true, 'message' => 'Product updated']);
    } catch (Exception $e) {
        logSystemError('products', 'Failed to update product', ['error' => $e->getMessage(), 'payload' => $data]);
        sendJSON(['success' => false, 'message' => 'Failed to update product: ' . $e->getMessage()], 500);
    }
}

function deleteProduct() {
    global $pdo;
    $data = json_decode(file_get_contents('php://input'), true);
    if (!isset($data['id'])) sendJSON(['success' => false, 'message' => 'Product ID required'], 400);
    try {
        $stmt = $pdo->prepare('UPDATE products SET is_active = 0, deleted_at = NOW() WHERE id = ? AND is_active = 1');
        $stmt->execute([(int)$data['id']]);
        if (checkSession()) {
            logActivity((int)$_SESSION['user_id'], 'archive_product', 'products', 'Archived product ID ' . (int)$data['id']);
        }
        sendJSON(['success' => true, 'message' => 'Product archived']);
    } catch (Exception $e) {
        logSystemError('products', 'Failed to archive product', ['error' => $e->getMessage(), 'payload' => $data]);
        sendJSON(['success' => false, 'message' => 'Failed to delete product'], 500);
    }
}

function notifyLowStockIfNeeded($productName, $stockValue) {
    global $pdo;

    $name = trim((string)$productName);
    $stock = (int)$stockValue;
    if ($name === '' || $stock <= 0 || $stock > 10) {
        return;
    }

    $title = 'Low stock alert';
    $message = $name . ' is low on stock (' . $stock . ' left).';

    try {
        $dupStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE type = ? AND title = ? AND message = ? AND is_read = 0');
        $dupStmt->execute(['low_stock', $title, $message]);
        if ((int)$dupStmt->fetchColumn() > 0) {
            return;
        }
    } catch (Exception $e) {
        logSystemError('products', 'Low stock duplicate check failed', ['error' => $e->getMessage(), 'product' => $name, 'stock' => $stock]);
    }

    createNotification('low_stock', $title, $message);
}

function designatedProductImageByName($productName) {
    $name = strtolower(trim((string)$productName));
    if ($name === '') {
        return '';
    }

    $map = [
        // Engines
        'air filter (high flow)' => '/FINAL_PRoject/assets/images/Air Filter (High Flow) — K&N.jpg',
        'alternator stator' => '/FINAL_PRoject/assets/images/Alternator Stator — Generic (1).jpg',
        'battery 12v 9ah' => '/FINAL_PRoject/assets/images/Battery 12V 9Ah — Yuasa.jpg',
        'carburetor (standard)' => '/FINAL_PRoject/assets/images/Carburetor Repair Kit — Generic.jpg',
        'carburetor repair kit' => '/FINAL_PRoject/assets/images/Carburetor Repair Kit — Generic.jpg',
        'cdi unit (ac)' => '/FINAL_PRoject/assets/images/CDI Unit (AC) — Generic.jpg',
        'cdi unit (dc)' => '/FINAL_PRoject/assets/images/CDI Unit (DC) — Racing Boy.jpg',
        'engine kit 125cc' => '/FINAL_PRoject/assets/images/Engine Oil 20W-50 - 1L — Shell.jpg',
        'engine oil 10w-40 - 1l' => '/FINAL_PRoject/assets/images/Engine Oil 20W-50 - 1L — Shell.jpg',
        'engine oil 20w-50 - 1l' => '/FINAL_PRoject/assets/images/Engine Oil 20W-50 - 1L — Shell.jpg',
        'front sprocket 14t' => '/FINAL_PRoject/assets/images/Sprocket Set (Front+Rear) — Generic.jpg',
        'gasket set (full)' => '/FINAL_PRoject/assets/images/Piston Kit (STD) — Generic.jpg',
        'piston kit (std)' => '/FINAL_PRoject/assets/images/Piston Kit (STD) — Generic.jpg',
        'radiator coolant 1l' => '/FINAL_PRoject/assets/images/Radiator Coolant 1L — Generic.jpg',
        'starter motor' => '/FINAL_PRoject/assets/images/Starter Motor — Generic.jpg',
        'timing chain kit' => '/FINAL_PRoject/assets/images/Timing Chain Kit — Generic.jpg',
        'voltage regulator/rectifier' => '/FINAL_PRoject/assets/images/Voltage RegulatorRectifier — Generic.jpg',
        // Brakes
        'brake cable (rear)' => '/FINAL_PRoject/assets/images/Brake Hose (Steel Braided) — Generic.jpg',
        'brake fluid dot4 - 500ml' => '/FINAL_PRoject/assets/images/Brake Fluid DOT4 - 500ml — Generic.jpg',
        'brake hose (steel braided)' => '/FINAL_PRoject/assets/images/Brake Hose (Steel Braided) — Generic.jpg',
        'brake lever set' => '/FINAL_PRoject/assets/images/Brake Lever Set — Racing Boy.jpg',
        'brake pads (carbon)' => '/FINAL_PRoject/assets/images/Disc Rotor (Rear) 220mm — Generic.jpg',
        'brake pads (front)' => '/FINAL_PRoject/assets/images/Disc Rotor (Rear) 220mm — Generic.jpg',
        'brake pads (rear)' => '/FINAL_PRoject/assets/images/Disc Rotor (Rear) 220mm — Generic.jpg',
        'disc rotor (front) 260mm' => '/FINAL_PRoject/assets/images/Disc Rotor (Rear) 220mm — Generic.jpg',
        'disc rotor (rear) 220mm' => '/FINAL_PRoject/assets/images/Disc Rotor (Rear) 220mm — Generic.jpg',
        'drum brake shoe (rear)' => '/FINAL_PRoject/assets/images/Brake Lever Set — Racing Boy.jpg',
        // Tires
        'tire 110/70-17 (front)' => '/FINAL_PRoject/assets/images/Tire 11070-17 (Front) — Dunlop.jpg',
        'tire 70/90-17 (front)' => '/FINAL_PRoject/assets/images/Tire 7090-17 (Front) — Maxxis.jpg',
        // Chains
        'chain cleaner 400ml' => '/FINAL_PRoject/assets/images/Chain Set 520 (120L) — EK Chain.jpg',
        'chain lubricant 400ml' => '/FINAL_PRoject/assets/images/Chain Set 520 (120L) — EK Chain.jpg',
        'chain set 428 (120l)' => '/FINAL_PRoject/assets/images/Chain Set 520 (120L) — EK Chain.jpg',
        'chain set 520 (120l)' => '/FINAL_PRoject/assets/images/Chain Set 520 (120L) — EK Chain.jpg',
        'sprocket set (front+rear)' => '/FINAL_PRoject/assets/images/Sprocket Set (Front+Rear) — Generic.jpg',
        // Electrical
        'led headlight assembly' => '/FINAL_PRoject/assets/images/LED Headlight Assembly — Generic.jpg',
        'signal light (amber)' => '/FINAL_PRoject/assets/images/Signal Light (Amber) — Generic.jpg',
        'speedometer cable' => '/FINAL_PRoject/assets/images/Speedometer Cable — Generic.jpg',
        'wiring harness (universal)' => '/FINAL_PRoject/assets/images/Wiring Harness (Universal) — Generic.jpg',
        // Body Parts
        'handlebar grips' => '/FINAL_PRoject/assets/images/Side Mirror Set — Generic.jpg',
        'side mirror set' => '/FINAL_PRoject/assets/images/Side Mirror Set — Generic.jpg',
        'throttle cable' => '/FINAL_PRoject/assets/images/Throttle Cable — Generic.jpg',
        // Accessories & Others
        'bearing set (wheel)' => '/FINAL_PRoject/assets/images/Steer Stem Bearing — Generic.jpg',
        'fork oil seal kit' => '/FINAL_PRoject/assets/images/Fork Oil Seal Kit — Generic.jpg',
        'fuel filter (inline)' => '/FINAL_PRoject/assets/images/Fuel Filter (Inline) — Generic.jpg',
        'oil drain plug bolt' => '/FINAL_PRoject/assets/images/Oil Drain Plug Bolt — Generic.jpg',
        'steer stem bearing' => '/FINAL_PRoject/assets/images/Steer Stem Bearing — Generic.jpg',
        'swingarm bearings' => '/FINAL_PRoject/assets/images/Swingarm Bearings — Generic.jpg',
        // Spark Plugs
        'spark plug (ngk cr7hsa)' => '/FINAL_PRoject/assets/images/Spark Plug (NGK CR7HSA) - NGK.jpg',
        'spark plug (iridium)' => '/FINAL_PRoject/assets/images/Spark Plug (Iridium) - NGK.jpg',
    ];

    if (isset($map[$name])) {
        return $map[$name];
    }

    // Fallback by keyword
    if (str_contains($name, 'stator')) {
        return '/FINAL_PRoject/assets/images/Alternator Stator — Generic (1).jpg';
    }
    if (str_contains($name, 'battery')) {
        return '/FINAL_PRoject/assets/images/Battery 12V 9Ah — Yuasa.jpg';
    }
    if (str_contains($name, 'air filter')) {
        return '/FINAL_PRoject/assets/images/Air Filter (High Flow) — K&N.jpg';
    }
    if (str_contains($name, 'brake pad')) {
        return '/FINAL_PRoject/assets/images/Disc Rotor (Rear) 220mm — Generic.jpg';
    }
    if (str_contains($name, 'chain')) {
        return '/FINAL_PRoject/assets/images/Chain Set 520 (120L) — EK Chain.jpg';
    }
    if (str_contains($name, 'tire')) {
        return '/FINAL_PRoject/assets/images/Tire 7090-17 (Front) — Maxxis.jpg';
    }
    if (str_contains($name, 'spark plug')) {
        return '/FINAL_PRoject/assets/images/Spark Plug (NGK CR7HSA) - NGK.jpg';
    }

    return '';
}
?>
