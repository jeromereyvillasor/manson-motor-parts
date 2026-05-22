<?php
ob_start();
require_once '../../config/db.php';

// Check if valid session and proper referrer (not direct access)
$hasValidSession = checkSession() && $_SESSION['user_type'] === 'customer';
$hasValidReferrer = isset($_SERVER['HTTP_REFERER']);

// If no valid session OR direct access without referrer, redirect to login
if (!$hasValidSession || !$hasValidReferrer) {
    ob_end_clean();
    header('Location: /pages/public/login.php');
    exit();
}
$userName = $_SESSION['user_name'];
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Cart - Manson Chua Motor Parts</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../../css/main.css" rel="stylesheet">
    <style>
        .toast-container { position: fixed; bottom: 1.5rem; right: 1.5rem; z-index: 9999; display: flex; flex-direction: column; gap: 8px; }
        .toast { padding: 12px 20px; border-radius: 8px; color: white; font-weight: 600; box-shadow: 0 4px 12px rgba(0,0,0,0.15); animation: slideIn 0.3s ease; }
        @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
    </style>
</head>
<body class="bg-gray-50 dark:bg-gray-900">
<div id="toastContainer" class="toast-container"></div>

<!-- Navigation -->
<nav class="sticky top-0 z-50 bg-white dark:bg-gray-800 shadow-lg border-b-4 border-red-600">
    <div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between">
        <a href="../../index.php" class="flex items-center gap-2">
            <div class="bg-red-600 text-white p-2 rounded-lg font-bold"><i class="fas fa-motorcycle"></i></div>
            <span class="font-bold text-black dark:text-white hidden sm:block">Manson Chua</span>
        </a>
        <div class="flex items-center gap-3">
            <span class="text-sm text-gray-600 dark:text-gray-400 hidden sm:block">Welcome, <?php echo htmlspecialchars($userName); ?></span>
            <a href="dashboard.php" class="text-gray-600 dark:text-gray-400 hover:text-red-600 text-sm font-medium"><i class="fas fa-user mr-1"></i>My Account</a>
            <a href="../public/products.php" class="text-gray-600 dark:text-gray-400 hover:text-red-600 text-sm font-medium"><i class="fas fa-arrow-left mr-1"></i>Continue Shopping</a>
        </div>
    </div>
</nav>

<!-- Header -->
<section class="bg-gradient-to-r from-red-600 to-red-800 text-white py-8 px-4">
    <div class="max-w-7xl mx-auto">
        <h1 class="text-3xl font-bold"><i class="fas fa-shopping-cart mr-3"></i>My Cart</h1>
        <p class="text-red-100 mt-1">Review your items before reserving</p>
    </div>
</section>

<main class="max-w-7xl mx-auto px-4 py-8">
    <!-- Loading -->
    <div id="loadingState" class="text-center py-16">
        <i class="fas fa-spinner fa-spin text-red-600 text-4xl mb-4"></i>
        <p class="text-gray-500">Loading your cart...</p>
    </div>

    <!-- Empty Cart -->
    <div id="emptyCart" class="hidden text-center py-16">
        <i class="fas fa-shopping-cart text-gray-200 text-6xl mb-4"></i>
        <h2 class="text-2xl font-bold text-gray-400 mb-2">Your cart is empty</h2>
        <p class="text-gray-400 mb-6">Browse our products and add items to your cart</p>
        <a href="../public/products.php" class="px-8 py-3 bg-red-600 text-white rounded-lg font-bold hover:bg-red-700 transition">
            <i class="fas fa-shopping-bag mr-2"></i>Shop Now
        </a>
    </div>

    <!-- Cart Content -->
    <div id="cartContent" class="hidden grid lg:grid-cols-3 gap-8">
        <!-- Cart Items -->
        <div class="lg:col-span-2">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow overflow-hidden">
                <div class="p-4 border-b border-gray-100 dark:border-gray-700 flex justify-between items-center">
                    <h2 class="text-lg font-bold text-black dark:text-white">Cart Items (<span id="cartCount">0</span>)</h2>
                    <button onclick="clearCart()" class="text-sm text-red-500 hover:text-red-700 font-medium hover:underline">
                        <i class="fas fa-trash mr-1"></i>Clear All
                    </button>
                </div>
                <div id="cartItemsList" class="divide-y divide-gray-100 dark:divide-gray-700"></div>
            </div>
        </div>

        <!-- Order Summary -->
        <div class="lg:col-span-1">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-6 sticky top-24">
                <h2 class="text-xl font-bold text-black dark:text-white mb-5">Order Summary</h2>

                <div class="space-y-3 mb-5">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600 dark:text-gray-400">Subtotal (<span id="summaryCount">0</span> items)</span>
                        <span class="font-medium text-black dark:text-white">₱<span id="summarySubtotal">0.00</span></span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600 dark:text-gray-400">Pickup (In-Store)</span>
                        <span class="text-green-600 font-medium">FREE</span>
                    </div>
                    <div class="border-t border-gray-200 dark:border-gray-600 pt-3 flex justify-between">
                        <span class="font-bold text-black dark:text-white text-lg">Total</span>
                        <span class="font-bold text-red-600 text-2xl">₱<span id="summaryTotal">0.00</span></span>
                    </div>
                </div>

                <!-- Pickup Date -->
                <div class="mb-4">
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Preferred Pickup Date</label>
                    <input type="date" id="pickupDate" class="w-full px-3 py-2 border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500"
                           min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                </div>

                <!-- Notes -->
                <div class="mb-5">
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Notes (optional)</label>
                    <textarea id="reserveNotes" rows="2" placeholder="Any special requests..." class="w-full px-3 py-2 text-sm border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500 resize-none"></textarea>
                </div>

                <button onclick="submitReservation()" id="reserveBtn"
                        class="w-full py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-bold transition flex items-center justify-center gap-2 mb-3">
                    <i class="fas fa-calendar-check"></i> Reserve / Pre-Order
                </button>

                <div class="bg-blue-50 dark:bg-blue-900/30 rounded-lg p-3 text-xs text-blue-700 dark:text-blue-300">
                    <i class="fas fa-info-circle mr-1"></i>
                    Reservations are subject to admin approval. You will be notified once approved.
                </div>
            </div>
        </div>
    </div>
</main>

<footer class="bg-black text-white py-6 px-4 mt-12 text-center text-gray-400 text-sm">
    <p>&copy; 2024 Manson Chua Motor Parts. All rights reserved.</p>
</footer>

<script>
const BASE_URL = '';
let cartData = [];

function toast(msg, type = 'success') {
    const c = document.getElementById('toastContainer');
    const div = document.createElement('div');
    const colors = { success: '#10b981', error: '#ef4444', info: '#3b82f6', warning: '#f59e0b' };
    div.className = 'toast';
    div.style.background = colors[type] || colors.info;
    div.textContent = msg;
    c.appendChild(div);
    setTimeout(() => div.remove(), 3000);
}

async function loadCart() {
    try {
        const r = await fetch(`${BASE_URL}/api/cart.php?action=get`);
        const d = await r.json();
        document.getElementById('loadingState').classList.add('hidden');
        if (d.success && d.data.length > 0) {
            cartData = d.data;
            renderCart(d.data, d.total);
            document.getElementById('cartContent').classList.remove('hidden');
            document.getElementById('cartContent').classList.add('grid');
        } else {
            document.getElementById('emptyCart').classList.remove('hidden');
        }
    } catch(e) {
        document.getElementById('loadingState').classList.add('hidden');
        document.getElementById('emptyCart').classList.remove('hidden');
    }
}

function renderCart(items, total) {
    document.getElementById('cartCount').textContent = items.length;
    document.getElementById('summaryCount').textContent = items.reduce((s, i) => s + parseInt(i.quantity), 0);
    const fmt = v => parseFloat(v).toLocaleString('en-PH', { minimumFractionDigits: 2 });
    document.getElementById('summarySubtotal').textContent = fmt(total);
    document.getElementById('summaryTotal').textContent = fmt(total);

    document.getElementById('cartItemsList').innerHTML = items.map(item => `
        <div class="p-4 flex items-center gap-4" id="item-${item.product_id}">
            <div class="bg-gradient-to-br from-red-400 to-red-600 w-16 h-16 rounded-lg flex items-center justify-center flex-shrink-0">
                <i class="fas fa-box text-white text-xl opacity-60"></i>
            </div>
            <div class="flex-1 min-w-0">
                <h3 class="font-bold text-gray-900 dark:text-white text-sm truncate">${item.name}</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">${item.category || ''} · ${item.brand || ''}</p>
                <p class="text-red-600 font-bold text-sm mt-0.5">₱${parseFloat(item.price).toLocaleString('en-PH', {minimumFractionDigits:2})}</p>
            </div>
            <div class="flex items-center gap-2">
                <button onclick="updateQty(${item.product_id}, ${parseInt(item.quantity)-1})" class="w-7 h-7 bg-gray-200 dark:bg-gray-700 rounded-lg font-bold text-sm flex items-center justify-center hover:bg-gray-300 dark:hover:bg-gray-600">-</button>
                <span class="w-8 text-center font-bold text-black dark:text-white text-sm">${item.quantity}</span>
                <button onclick="updateQty(${item.product_id}, ${parseInt(item.quantity)+1})" class="w-7 h-7 bg-gray-200 dark:bg-gray-700 rounded-lg font-bold text-sm flex items-center justify-center hover:bg-gray-300 dark:hover:bg-gray-600">+</button>
            </div>
            <div class="text-right ml-4">
                <p class="font-bold text-gray-900 dark:text-white text-sm">₱${parseFloat(item.subtotal).toLocaleString('en-PH', {minimumFractionDigits:2})}</p>
                <button onclick="removeItem(${item.product_id})" class="text-red-400 hover:text-red-600 text-xs mt-1"><i class="fas fa-trash"></i> Remove</button>
            </div>
        </div>
    `).join('');
}

async function updateQty(productId, newQty) {
    if (newQty < 1) { removeItem(productId); return; }
    try {
        const r = await fetch(`${BASE_URL}/api/cart.php?action=update`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ product_id: productId, quantity: newQty })
        });
        const d = await r.json();
        if (d.success) loadCart();
        else toast(d.message, 'error');
    } catch(e) { toast('Error updating cart', 'error'); }
}

async function removeItem(productId) {
    try {
        const r = await fetch(`${BASE_URL}/api/cart.php?action=remove`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ product_id: productId })
        });
        const d = await r.json();
        if (d.success) { toast('Item removed', 'info'); loadCart(); }
        else toast(d.message, 'error');
    } catch(e) { toast('Error removing item', 'error'); }
}

async function clearCart() {
    if (!confirm('Clear all items from cart?')) return;
    try {
        const r = await fetch(`${BASE_URL}/api/cart.php?action=clear`, { method: 'POST' });
        const d = await r.json();
        if (d.success) {
            toast('Cart cleared', 'info');
            document.getElementById('cartContent').classList.add('hidden');
            document.getElementById('cartContent').classList.remove('grid');
            document.getElementById('emptyCart').classList.remove('hidden');
        }
    } catch(e) { toast('Error', 'error'); }
}

async function submitReservation() {
    if (cartData.length === 0) { toast('Cart is empty', 'error'); return; }
    const pickupDate = document.getElementById('pickupDate').value;
    if (!pickupDate) { toast('Please select a pickup date', 'warning'); return; }

    const btn = document.getElementById('reserveBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

    const items = cartData.map(item => ({ product_id: item.product_id, quantity: parseInt(item.quantity) }));
    try {
        const r = await fetch(`${BASE_URL}/api/reservations.php?action=create`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ items, pickup_date: pickupDate, notes: document.getElementById('reserveNotes').value })
        });
        const d = await r.json();
        if (d.success) {
            toast(`Reservation #${d.reservation_id} submitted! Total: ₱${parseFloat(d.total).toLocaleString('en-PH', {minimumFractionDigits:2})}`, 'success');
            setTimeout(() => window.location.href = 'dashboard.php', 2000);
        } else {
            toast(d.message, 'error');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-calendar-check"></i> Reserve / Pre-Order';
        }
    } catch(e) {
        toast('Reservation failed. Try again.', 'error');
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-calendar-check"></i> Reserve / Pre-Order';
    }
}

document.addEventListener('DOMContentLoaded', loadCart);
</script>
</body>
</html>
