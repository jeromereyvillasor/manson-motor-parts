<?php
require_once '../../config/db.php';
$isLoggedIn = checkSession();
$isCustomer = $isLoggedIn && $_SESSION['user_type'] === 'customer';

$productId = (int)($_GET['id'] ?? 0);
if (!$productId) {
    header('Location: /pages/public/products.php');
    exit();
}

// Fetch product
$stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
$stmt->execute([$productId]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    header('Location: /pages/public/products.php');
    exit();
}

// Related products (same category, different id)
$relStmt = $pdo->prepare('SELECT id, name, price, stock, category FROM products WHERE category = ? AND id != ? LIMIT 4');
$relStmt->execute([$product['category'], $productId]);
$relatedProducts = $relStmt->fetchAll(PDO::FETCH_ASSOC);

$stockStatus = $product['stock'] > 10 ? 'in-stock' : ($product['stock'] > 0 ? 'low-stock' : 'out-of-stock');
$stockLabel  = $product['stock'] > 10 ? "In Stock ({$product['stock']})" : ($product['stock'] > 0 ? "Low Stock ({$product['stock']})" : 'Out of Stock');
$stockColor  = $product['stock'] > 10 ? 'text-green-600' : ($product['stock'] > 0 ? 'text-yellow-600' : 'text-red-500');
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> - Manson Chua Motor Parts</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../../css/main.css" rel="stylesheet">
    <style>
        .toast-container { position: fixed; bottom: 1.5rem; right: 1.5rem; z-index: 9999; display: flex; flex-direction: column; gap: 8px; }
        .toast { padding: 12px 20px; border-radius: 8px; color: white; font-weight: 600; box-shadow: 0 4px 12px rgba(0,0,0,.15); animation: slideIn .3s ease; }
        @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
    </style>
</head>
<body class="bg-gray-50 dark:bg-gray-900">
<div id="toastContainer" class="toast-container"></div>

<!-- Navigation -->
<nav class="sticky top-0 z-50 bg-white dark:bg-gray-800 shadow-lg border-b-4 border-red-600">
    <div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between">
        <a href="../../index.php" class="flex items-center gap-2 hover:opacity-80">
            <div class="bg-red-600 text-white p-2 rounded-lg font-bold"><i class="fas fa-motorcycle"></i></div>
            <span class="font-bold text-black dark:text-white hidden sm:block">Manson Chua</span>
        </a>
        <div class="flex items-center gap-3">
            <?php if ($isCustomer): ?>
            <a href="cart.php" class="relative p-2 text-gray-700 dark:text-white hover:text-red-600" title="Cart">
                <i class="fas fa-shopping-cart text-xl"></i>
            </a>
            <?php endif; ?>
            <a href="../public/products.php" class="text-gray-600 dark:text-gray-400 hover:text-red-600 text-sm font-medium"><i class="fas fa-arrow-left mr-1"></i>Back</a>
        </div>
    </div>
</nav>

<!-- Breadcrumb -->
<div class="max-w-7xl mx-auto px-4 py-3 text-sm text-gray-500 dark:text-gray-400">
    <a href="../../index.php" class="hover:text-red-600">Home</a>
    <i class="fas fa-chevron-right mx-2 text-xs"></i>
    <a href="../public/products.php" class="hover:text-red-600">Products</a>
    <i class="fas fa-chevron-right mx-2 text-xs"></i>
    <a href="../public/products.php?category=<?php echo urlencode($product['category']); ?>" class="hover:text-red-600"><?php echo htmlspecialchars($product['category']); ?></a>
    <i class="fas fa-chevron-right mx-2 text-xs"></i>
    <span class="text-gray-900 dark:text-white font-medium"><?php echo htmlspecialchars($product['name']); ?></span>
</div>

<main class="max-w-7xl mx-auto px-4 pb-12">
    <!-- Product Detail -->
    <div class="grid md:grid-cols-2 gap-8 mb-12">
        <!-- Product Image -->
        <div>
            <div class="bg-gradient-to-br from-red-400 to-red-700 rounded-xl h-80 md:h-96 flex items-center justify-center shadow-lg mb-4">
                <i class="fas fa-box text-white text-8xl opacity-30"></i>
            </div>
            <?php if ($product['stock'] > 0): ?>
            <div class="bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-700 rounded-lg p-3 flex items-center gap-3">
                <i class="fas fa-shield-check text-green-600 text-xl"></i>
                <div>
                    <p class="text-sm font-bold text-green-700 dark:text-green-400">Authentic &amp; Guaranteed</p>
                    <p class="text-xs text-green-600 dark:text-green-500">All products are 100% authentic motorcycle parts</p>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Product Info -->
        <div>
            <!-- Badges -->
            <div class="flex flex-wrap gap-2 mb-3">
                <span class="text-xs bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300 px-3 py-1 rounded-full font-semibold"><?php echo htmlspecialchars($product['category']); ?></span>
                <span class="text-xs bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300 px-3 py-1 rounded-full font-semibold capitalize"><?php echo htmlspecialchars($product['condition_type'] ?? 'new'); ?></span>
            </div>

            <h1 class="text-3xl md:text-4xl font-bold text-black dark:text-white mb-2"><?php echo htmlspecialchars($product['name']); ?></h1>

            <!-- Brand & SKU -->
            <p class="text-gray-500 dark:text-gray-400 mb-4">Brand: <strong class="text-black dark:text-white"><?php echo htmlspecialchars($product['brand'] ?? 'Generic'); ?></strong>  &bull;  SKU: <strong class="text-black dark:text-white">MCM-<?php echo str_pad($product['id'], 5, '0', STR_PAD_LEFT); ?></strong></p>

            <!-- Price & Stock -->
            <div class="bg-gray-50 dark:bg-gray-800 rounded-xl p-5 mb-5">
                <p class="text-5xl font-bold text-red-600 mb-3">₱<?php echo number_format($product['price'], 2); ?></p>
                <div class="flex items-center gap-2">
                    <?php if ($product['stock'] > 10): ?>
                        <span class="inline-flex items-center gap-1.5 bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-400 px-3 py-1.5 rounded-full text-sm font-bold">
                            <i class="fas fa-check-circle"></i> In Stock (<?php echo $product['stock']; ?> available)
                        </span>
                    <?php elseif ($product['stock'] > 0): ?>
                        <span class="inline-flex items-center gap-1.5 bg-yellow-100 text-yellow-700 dark:bg-yellow-900 dark:text-yellow-400 px-3 py-1.5 rounded-full text-sm font-bold">
                            <i class="fas fa-exclamation-triangle"></i> Low Stock (<?php echo $product['stock']; ?> left)
                        </span>
                    <?php else: ?>
                        <span class="inline-flex items-center gap-1.5 bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-400 px-3 py-1.5 rounded-full text-sm font-bold">
                            <i class="fas fa-times-circle"></i> Out of Stock
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Description -->
            <div class="mb-5">
                <p class="text-gray-600 dark:text-gray-400 leading-relaxed"><?php echo htmlspecialchars($product['description'] ?? 'Premium quality motorcycle part.'); ?></p>
            </div>

            <!-- Quantity & Actions -->
            <div class="bg-white dark:bg-gray-800 border-2 border-gray-100 dark:border-gray-700 rounded-xl p-5 mb-5">
                <div class="flex items-center gap-4 mb-4">
                    <label class="font-bold text-black dark:text-white text-sm">Quantity:</label>
                    <div class="flex items-center gap-2">
                        <button onclick="changeQty(-1)" class="w-9 h-9 bg-gray-100 dark:bg-gray-700 rounded-lg font-bold text-lg flex items-center justify-center hover:bg-gray-200 dark:hover:bg-gray-600 transition">-</button>
                        <input type="number" id="qty" value="1" min="1" max="<?php echo $product['stock']; ?>"
                               class="w-16 text-center border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg py-2 font-bold focus:outline-none focus:border-red-500">
                        <button onclick="changeQty(1)" class="w-9 h-9 bg-gray-100 dark:bg-gray-700 rounded-lg font-bold text-lg flex items-center justify-center hover:bg-gray-200 dark:hover:bg-gray-600 transition">+</button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <?php if ($product['stock'] > 0): ?>
                    <button onclick="addToCart()" class="py-3 bg-red-600 hover:bg-red-700 text-white rounded-lg font-bold transition flex items-center justify-center gap-2 text-lg">
                        <i class="fas fa-cart-plus"></i> Add to Cart
                    </button>
                    <?php else: ?>
                    <button disabled class="py-3 bg-gray-300 text-gray-500 rounded-lg font-bold cursor-not-allowed flex items-center justify-center gap-2 text-lg">
                        <i class="fas fa-cart-plus"></i> Out of Stock
                    </button>
                    <?php endif; ?>
                    <button onclick="reserveItem()" class="py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-bold transition flex items-center justify-center gap-2 text-lg">
                        <i class="fas fa-calendar-check"></i> Reserve / Pre-Order
                    </button>
                </div>
            </div>

            <!-- Info Badges -->
            <div class="grid grid-cols-2 gap-3 text-sm">
                <div class="flex items-center gap-2 text-gray-600 dark:text-gray-400">
                    <i class="fas fa-store text-red-600"></i>
                    <span>In-Store Pickup Only</span>
                </div>
                <div class="flex items-center gap-2 text-gray-600 dark:text-gray-400">
                    <i class="fas fa-shield-alt text-red-600"></i>
                    <span>100% Authentic</span>
                </div>
                <div class="flex items-center gap-2 text-gray-600 dark:text-gray-400">
                    <i class="fas fa-calendar text-red-600"></i>
                    <span>Pre-orders accepted</span>
                </div>
                <div class="flex items-center gap-2 text-gray-600 dark:text-gray-400">
                    <i class="fas fa-headset text-red-600"></i>
                    <span>Expert support</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Related Products -->
    <?php if (!empty($relatedProducts)): ?>
    <section>
        <h2 class="text-2xl font-bold text-black dark:text-white mb-6">Related Products</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <?php foreach ($relatedProducts as $rel): ?>
            <a href="product-detail.php?id=<?php echo $rel['id']; ?>"
               class="bg-white dark:bg-gray-800 rounded-xl shadow hover:shadow-xl overflow-hidden transition transform hover:-translate-y-1 block">
                <div class="bg-gradient-to-br from-red-400 to-red-700 h-32 flex items-center justify-center">
                    <i class="fas fa-box text-white text-4xl opacity-30"></i>
                </div>
                <div class="p-3">
                    <p class="text-xs text-red-600 font-semibold mb-0.5"><?php echo htmlspecialchars($rel['category']); ?></p>
                    <h3 class="font-bold text-sm text-black dark:text-white mb-1 leading-tight line-clamp-2"><?php echo htmlspecialchars($rel['name']); ?></h3>
                    <p class="text-red-600 font-bold">₱<?php echo number_format($rel['price'], 2); ?></p>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</main>

<footer class="bg-black text-white py-6 px-4 mt-12 text-center text-gray-400 text-sm">
    <p>&copy; 2024 Manson Chua Motor Parts. All rights reserved.</p>
</footer>

<script>
const BASE_URL = '';
const IS_CUSTOMER = <?php echo $isCustomer ? 'true' : 'false'; ?>;
const PRODUCT_ID = <?php echo $product['id']; ?>;
const MAX_STOCK = <?php echo $product['stock']; ?>;

function toast(msg, type='success') {
    const c = document.getElementById('toastContainer');
    const div = document.createElement('div');
    const colors = { success: '#10b981', error: '#ef4444', info: '#3b82f6', warning: '#f59e0b' };
    div.className = 'toast';
    div.style.background = colors[type] || colors.info;
    div.textContent = msg;
    c.appendChild(div);
    setTimeout(() => div.remove(), 3000);
}

function changeQty(delta) {
    const input = document.getElementById('qty');
    let val = parseInt(input.value) + delta;
    if (val < 1) val = 1;
    if (val > MAX_STOCK && MAX_STOCK > 0) val = MAX_STOCK;
    input.value = val;
}

async function addToCart() {
    if (!IS_CUSTOMER) {
        toast('Please login to add to cart', 'info');
        setTimeout(() => window.location.href = `${BASE_URL}/pages/public/login.php`, 1500);
        return;
    }
    const qty = parseInt(document.getElementById('qty').value) || 1;
    try {
        const r = await fetch(`${BASE_URL}/api/cart.php?action=add`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ product_id: PRODUCT_ID, quantity: qty })
        });
        const d = await r.json();
        if (d.success) {
            toast(d.message, 'success');
        } else {
            toast(d.message, 'error');
        }
    } catch(e) { toast('Error adding to cart', 'error'); }
}

function reserveItem() {
    if (!IS_CUSTOMER) {
        toast('Please login to reserve', 'info');
        setTimeout(() => window.location.href = `${BASE_URL}/pages/public/login.php`, 1500);
        return;
    }
    const qty = parseInt(document.getElementById('qty').value) || 1;
    const reserveData = { items: [{ product_id: PRODUCT_ID, name: '<?php echo addslashes(htmlspecialchars($product['name'])); ?>', quantity: qty }] };
    sessionStorage.setItem('reserveItems', JSON.stringify(reserveData));
    window.location.href = `${BASE_URL}/pages/customer/reservation.php`;
}
</script>
</body>
</html>
