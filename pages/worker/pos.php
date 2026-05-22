<?php
ob_start();
require_once '../../config/db.php';

// Check if valid session and proper referrer (not direct access)
$hasValidSession = checkSession() && in_array($_SESSION['user_type'], ['worker', 'admin', 'manager']);
$hasValidReferrer = isset($_SERVER['HTTP_REFERER']);

// If no valid session OR direct access without referrer, redirect to login
if (!$hasValidSession || !$hasValidReferrer) {
    ob_end_clean();
    header('Location: /pages/public/admin-login.php');
    exit();
}
$workerName = $_SESSION['user_name'];
$workerId   = $_SESSION['user_id'];
$dashboardLink = $_SESSION['user_type'] === 'manager' ? '../manager/dashboard.php' : '../admin/dashboard.php';
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS System - Manson Chua Motor Parts</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../../css/main.css" rel="stylesheet">
    <style>
        body { overflow: hidden; }
        .pos-left  { height: calc(100vh - 64px); overflow-y: auto; }
        .pos-right { height: calc(100vh - 64px); overflow-y: auto; }
        .product-btn { transition: all .2s; }
        .product-btn:hover { transform: scale(1.02); }
        .product-btn:active { transform: scale(0.98); }
        .toast-container { position:fixed; bottom:1.5rem; right:1.5rem; z-index:9999; display:flex; flex-direction:column; gap:8px; }
        .toast { padding:10px 18px; border-radius:8px; color:white; font-weight:600; box-shadow:0 4px 12px rgba(0,0,0,.2); animation:slideIn .3s ease; }
        @keyframes slideIn { from{transform:translateX(100%);opacity:0} to{transform:translateX(0);opacity:1} }
        @media print { nav, .no-print { display:none!important; } }
        
        /* Mobile Cart Overlay */
        .cart-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.5);
            z-index: 40;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s;
        }
        .cart-overlay.active {
            opacity: 1;
            visibility: visible;
        }
        .cart-panel {
            position: fixed;
            top: 64px;
            right: 0;
            bottom: 0;
            width: 100%;
            max-width: 400px;
            background: white;
            z-index: 41;
            transform: translateX(100%);
            transition: transform 0.3s ease;
        }
        .dark .cart-panel {
            background: #1f2937;
        }
        .cart-panel.active {
            transform: translateX(0);
        }
        @media (min-width: 1024px) {
            .cart-overlay, .cart-panel { display: none; }
            .cart-panel.active { display: none; }
        }
        @media (min-width: 1024px) {
            .desktop-cart { display: flex !important; }
        }
        @media (max-width: 1023px) {
            .desktop-cart { display: none !important; }
        }
    </style>
</head>
<body class="bg-gray-100 dark:bg-gray-900">
<div id="toastContainer" class="toast-container"></div>

<!-- Navigation -->
<nav class="fixed top-0 left-0 right-0 z-50 bg-black text-white h-16 flex items-center px-4 border-b-4 border-red-600">
    <div class="w-full flex justify-between items-center">
        <div class="flex items-center gap-3">
            <button onclick="window.history.back()" class="text-gray-300 hover:text-red-400 text-sm mr-2" title="Go Back">
                <i class="fas fa-angle-double-left text-lg"></i>
            </button>
            <div class="bg-red-600 p-2 rounded-lg"><i class="fas fa-cash-register"></i></div>
            <h1 class="font-bold text-lg hidden sm:block">POS System</h1>
        </div>
        <div class="flex items-center gap-4">
            <div class="bg-gray-800 px-3 py-1.5 rounded-lg flex items-center gap-2 text-sm">
                <i class="fas fa-clock text-red-500"></i>
                <span id="currentTime">00:00:00</span>
            </div>
            <div class="text-sm text-gray-300 hidden md:block">
                <i class="fas fa-user-circle mr-1"></i><?php echo htmlspecialchars($workerName); ?>
            </div>
            <?php if (in_array($_SESSION['user_type'], ['admin', 'manager'])): ?>
            <a href="<?php echo $dashboardLink; ?>" class="text-gray-300 hover:text-red-400 text-sm" title="Dashboard"><i class="fas fa-cog"></i></a>
            <?php endif; ?>
            <button onclick="logout()" class="text-gray-300 hover:text-red-400 text-sm"><i class="fas fa-sign-out-alt"></i></button>
        </div>
    </div>
</nav>

<!-- Mobile Cart Toggle Button -->
<button id="mobileCartToggle" class="lg:hidden fixed bottom-4 right-4 z-40 bg-red-600 text-white p-4 rounded-full shadow-lg hover:bg-red-700 transition flex items-center gap-2">
    <i class="fas fa-shopping-cart"></i>
    <span id="mobileCartCount" class="bg-white text-red-600 text-xs font-bold px-2 py-0.5 rounded-full">0</span>
</button>

<!-- Cart Overlay for Mobile -->
<div id="cartOverlay" class="cart-overlay lg:hidden"></div>
<div id="cartPanel" class="cart-panel lg:hidden flex flex-col">
    <div class="flex items-center justify-between p-4 border-b dark:border-gray-700">
        <h2 class="text-lg font-bold dark:text-white"><i class="fas fa-shopping-cart mr-2"></i>Cart</h2>
        <button id="closeCart" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
            <i class="fas fa-times text-xl"></i>
        </button>
    </div>
    <div class="flex-1 overflow-y-auto p-3" id="mobileCartItems"></div>
    <div class="p-4 border-t dark:border-gray-700 space-y-3">
        <div class="flex justify-between text-sm">
            <span class="text-gray-600 dark:text-gray-400">Subtotal</span>
            <span class="font-bold dark:text-white">₱<span id="mobileSubtotal">0.00</span></span>
        </div>
        <div class="flex justify-between text-lg font-bold border-t dark:border-gray-600 pt-2">
            <span class="dark:text-white">Total</span>
            <span class="text-red-600">₱<span id="mobileTotal">0.00</span></span>
        </div>
        <div class="w-full px-3 py-2 bg-gray-100 dark:bg-gray-700 border dark:border-gray-600 rounded-lg text-sm text-center font-bold text-gray-700 dark:text-gray-300">
            💵 Cash Payment
        </div>
        <input type="number" id="mobileAmountPaid" placeholder="Amount Paid" min="0"
               class="w-full px-3 py-2 border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg text-sm text-right font-bold">
        <div class="bg-green-50 dark:bg-green-900/30 rounded-lg p-2">
            <p class="text-xs text-gray-500 dark:text-gray-400">Change:</p>
            <p class="text-xl font-bold text-green-600 dark:text-green-400">₱<span id="mobileChange">0.00</span></p>
        </div>
        <div class="grid grid-cols-2 gap-2">
            <button id="mobileClearBtn" class="py-2 bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-white rounded-lg font-bold text-sm">
                <i class="fas fa-trash mr-1"></i>Clear
            </button>
            <button id="mobileCheckoutBtn" class="py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg font-bold text-sm">
                <i class="fas fa-check mr-1"></i>Checkout
            </button>
        </div>
    </div>
</div>

<!-- POS Layout -->
<div class="mt-16 grid lg:grid-cols-3 gap-0 h-[calc(100vh-64px)]">

    <!-- Left: Product Browser -->
    <div class="lg:col-span-2 pos-left bg-gray-50 dark:bg-gray-900 p-2 sm:p-4">
        <!-- Search & Category Filter -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-3 mb-3">
            <div class="flex gap-2 mb-3">
                <div class="flex-1 relative">
                    <i class="fas fa-search absolute left-3 top-2.5 text-gray-400 text-sm"></i>
                    <input type="text" id="posSearch" placeholder="Search product or scan..."
                           class="w-full pl-9 pr-4 py-2 text-sm border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500">
                </div>
            </div>
            <!-- Category Tabs -->
            <div class="flex gap-2 overflow-x-auto pb-1 scrollbar-hide">
                <button onclick="setCat('')" id="cat-all" class="cat-btn px-3 py-1.5 bg-red-600 text-white rounded-full text-xs font-bold whitespace-nowrap">All</button>
                <button onclick="setCat('Engines')" id="cat-Engines" class="cat-btn px-3 py-1.5 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-full text-xs font-bold hover:bg-gray-300 dark:hover:bg-gray-600 transition whitespace-nowrap">Engines</button>
                <button onclick="setCat('Brakes')" id="cat-Brakes" class="cat-btn px-3 py-1.5 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-full text-xs font-bold hover:bg-gray-300 dark:hover:bg-gray-600 transition whitespace-nowrap">Brakes</button>
                <button onclick="setCat('Tires')" id="cat-Tires" class="cat-btn px-3 py-1.5 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-full text-xs font-bold hover:bg-gray-300 dark:hover:bg-gray-600 transition whitespace-nowrap">Tires</button>
                <button onclick="setCat('Chains')" id="cat-Chains" class="cat-btn px-3 py-1.5 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-full text-xs font-bold hover:bg-gray-300 dark:hover:bg-gray-600 transition whitespace-nowrap">Chains</button>
                <button onclick="setCat('Electrical')" id="cat-Electrical" class="cat-btn px-3 py-1.5 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-full text-xs font-bold hover:bg-gray-300 dark:hover:bg-gray-600 transition whitespace-nowrap">Electrical</button>
                <button onclick="setCat('Accessories')" id="cat-Accessories" class="cat-btn px-3 py-1.5 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-full text-xs font-bold hover:bg-gray-300 dark:hover:bg-gray-600 transition whitespace-nowrap">Accessories</button>
                <button onclick="setCat('Body Parts')" id="cat-Body Parts" class="cat-btn px-3 py-1.5 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-full text-xs font-bold hover:bg-gray-300 dark:hover:bg-gray-600 transition whitespace-nowrap">Body</button>
                <button onclick="setCat('Safety')" id="cat-Safety" class="cat-btn px-3 py-1.5 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-full text-xs font-bold hover:bg-gray-300 dark:hover:bg-gray-600 transition whitespace-nowrap">Safety</button>
            </div>
        </div>

        <!-- Products Grid -->
        <div id="posLoadingState" class="text-center py-8">
            <i class="fas fa-spinner fa-spin text-red-600 text-2xl"></i>
            <p class="text-gray-500 text-sm mt-1">Loading products...</p>
        </div>
        <div id="posError" class="hidden text-center py-8 text-red-500">
            <i class="fas fa-exclamation-circle text-3xl mb-2"></i>
            <p class="text-sm font-bold">Error loading products</p>
            <p id="posErrorMsg" class="text-xs mt-1"></p>
            <button onclick="loadPOSProducts(1)" class="mt-3 px-4 py-2 bg-red-600 text-white rounded-lg text-sm">Retry</button>
        </div>
        <div id="posEmpty" class="hidden text-center py-8 text-gray-400">
            <i class="fas fa-search text-3xl mb-2"></i>
            <p class="text-sm">No products found</p>
        </div>
        <div id="posProductsGrid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-2 sm:gap-3 hidden"></div>
        <!-- Pagination -->
        <div id="posPagination" class="flex justify-center gap-2 mt-3 flex-wrap"></div>
    </div>

    <!-- Right: Cart & Checkout (Desktop Only) -->
    <div class="lg:col-span-1 pos-right desktop-cart bg-white dark:bg-gray-800 border-l-2 border-gray-200 dark:border-gray-700 flex flex-col">
        <!-- Cart Header -->
        <div class="bg-red-600 text-white p-4">
            <div class="flex justify-between items-center">
                <h2 class="text-lg font-bold flex items-center gap-2"><i class="fas fa-shopping-cart"></i> Cart</h2>
                <span class="text-sm text-red-100"><span id="cartItemCount">0</span> items</span>
            </div>
            <!-- Customer Name -->
            <div class="mt-2">
                <input type="text" id="customerName" placeholder="Customer name (optional)"
                       class="w-full px-3 py-1.5 text-sm rounded-lg bg-red-700 border border-red-500 text-white placeholder-red-300 focus:outline-none focus:border-white">
            </div>
        </div>

        <!-- Cart Items -->
        <div class="flex-1 overflow-y-auto p-3" id="cartItems">
            <div id="cartEmpty" class="text-center py-8 text-gray-400">
                <i class="fas fa-shopping-cart text-3xl mb-2 opacity-30"></i>
                <p class="text-sm">Cart is empty</p>
                <p class="text-xs">Click a product to add</p>
            </div>
        </div>

        <!-- Summary & Payment -->
        <div class="p-3 border-t border-gray-200 dark:border-gray-700 space-y-2">
            <div class="flex justify-between text-sm">
                <span class="text-gray-600 dark:text-gray-400">Subtotal</span>
                <span class="font-bold text-black dark:text-white">₱<span id="subtotal">0.00</span></span>
            </div>
            <div class="flex justify-between text-base border-t border-gray-200 dark:border-gray-600 pt-2">
                <span class="font-bold text-black dark:text-white">Total</span>
                <span class="text-2xl font-bold text-red-600">₱<span id="totalAmount">0.00</span></span>
            </div>

            <!-- Payment Method (Cash Only) -->
            <div class="w-full px-3 py-2 bg-gray-100 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg text-sm text-center font-bold text-gray-700 dark:text-gray-300">
                💵 Cash Payment
            </div>
            <input type="hidden" id="paymentMethod" value="cash">

            <!-- Amount Paid -->
            <div>
                <label class="text-xs font-bold text-gray-600 dark:text-gray-400 block mb-1">Amount Paid (₱)</label>
                <input type="number" id="amountPaid" placeholder="0.00" min="0"
                       class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg text-sm focus:outline-none focus:border-red-500 text-right text-lg font-bold">
            </div>

            <!-- Change -->
            <div class="bg-green-50 dark:bg-green-900/30 rounded-lg p-3">
                <p class="text-xs text-gray-500 dark:text-gray-400 mb-0.5">Change Due:</p>
                <p class="text-2xl font-bold text-green-600 dark:text-green-400">₱<span id="changeDue">0.00</span></p>
            </div>

            <!-- Notes -->
            <input type="text" id="txnNotes" placeholder="Notes (optional)"
                   class="w-full px-3 py-1.5 text-xs border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500">

            <!-- Action Buttons -->
            <div class="grid grid-cols-2 gap-2 pt-1">
                <button id="clearBtn" class="py-2.5 bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-white rounded-lg font-bold text-sm hover:bg-gray-300 dark:hover:bg-gray-600 transition">
                    <i class="fas fa-trash mr-1"></i>Clear
                </button>
                <button id="checkoutBtn" class="py-2.5 bg-green-600 hover:bg-green-700 text-white rounded-lg font-bold text-sm transition">
                    <i class="fas fa-check mr-1"></i>Checkout
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Receipt Modal -->
<div id="receiptModal" class="hidden fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl max-w-sm w-full max-h-[90vh] overflow-y-auto">
        <div class="p-5 text-center">
            <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
                <i class="fas fa-check text-green-600 text-2xl"></i>
            </div>
            <h2 class="text-xl font-bold text-black dark:text-white mb-1">Transaction Complete!</h2>
            <p class="text-gray-500 text-sm mb-4">Order #<span id="receiptOrderId" class="font-bold text-red-600"></span></p>
            <div id="receiptContent" class="text-left bg-gray-50 dark:bg-gray-700 rounded-lg p-4 mb-4 text-sm font-mono space-y-1"></div>
            <div class="grid grid-cols-2 gap-3">
                <button onclick="closeReceipt()" class="py-2 border-2 border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg font-bold text-sm">New Sale</button>
                <button onclick="window.print()" class="py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg font-bold text-sm transition"><i class="fas fa-print mr-1"></i>Print</button>
            </div>
        </div>
    </div>
</div>

<script>
// Debug: log startup
console.log('POS script starting...');

const BASE_URL = '';
const CART_STORAGE_KEY = 'pos_cart';
let cart = {};        // { productId: { id, name, price, quantity, stock } }
let currentCat = '';
let currentPage = 1, totalPages = 1;
let searchTimer;

// Initialize dark mode from localStorage
try {
    const savedMode = localStorage.getItem('darkMode');
    if (savedMode === 'true' || (savedMode === null && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        document.documentElement.classList.add('dark');
    }
} catch (e) {
    console.error('Dark mode init error:', e);
}

// Load cart from localStorage on init
function loadCart() {
    try {
        const stored = localStorage.getItem(CART_STORAGE_KEY);
        if (stored) {
            cart = JSON.parse(stored);
        }
    } catch (e) {
        cart = {};
    }
}

// Save cart to localStorage
function saveCart() {
    try {
        localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(cart));
    } catch (e) {}
}

// Time display
function updateTime() { document.getElementById('currentTime').textContent = new Date().toLocaleTimeString(); }
setInterval(updateTime, 1000); updateTime();

function toast(msg, type='success') {
    const c = document.getElementById('toastContainer');
    const d = document.createElement('div');
    const colors = {success:'#10b981',error:'#ef4444',info:'#3b82f6',warning:'#f59e0b'};
    d.className='toast'; d.style.background=colors[type]||colors.info; d.textContent=msg;
    c.appendChild(d); setTimeout(()=>d.remove(),2500);
}

function setCat(cat) {
    currentCat = cat;
    currentPage = 1;
    document.querySelectorAll('.cat-btn').forEach(btn => {
        btn.className = 'cat-btn px-3 py-1.5 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-full text-xs font-bold hover:bg-gray-300 transition';
    });
    const key = cat || 'all';
    const active = document.getElementById('cat-' + key);
    if (active) active.className = 'cat-btn px-3 py-1.5 bg-red-600 text-white rounded-full text-xs font-bold';
    loadPOSProducts();
}

async function loadPOSProducts(page=1) {
    currentPage = page;
    const search = document.getElementById('posSearch').value.trim();
    const params = new URLSearchParams({ action: 'list', page, per_page: 20, sort: 'name-asc', include_out_of_stock: '0' });
    if (search) params.set('search', search);
    if (currentCat) params.set('category', currentCat);

    document.getElementById('posLoadingState').classList.remove('hidden');
    document.getElementById('posProductsGrid').classList.add('hidden');
    document.getElementById('posEmpty').classList.add('hidden');
    document.getElementById('posError').classList.add('hidden');

    try {
        const r = await fetch(`${BASE_URL}/api/products.php?${params}`);
        const d = await r.json();
        document.getElementById('posLoadingState').classList.add('hidden');
        console.log('API Response:', d);
        if (d.success && d.data && d.data.length > 0) {
            totalPages = d.total_pages || 1;
            renderPOSProducts(d.data);
            renderPOSPagination();
            document.getElementById('posProductsGrid').classList.remove('hidden');
        } else {
            document.getElementById('posEmpty').classList.remove('hidden');
        }
    } catch(e) {
        console.error('Load error:', e);
        document.getElementById('posLoadingState').classList.add('hidden');
        document.getElementById('posError').classList.remove('hidden');
        document.getElementById('posErrorMsg').textContent = e.message || 'Network error';
        toast('Failed to load products', 'error');
    }
}

function renderPOSProducts(products) {
    try {
        const icons = { Engines:'fa-cog', Brakes:'fa-circle-dot', Tires:'fa-circle', Chains:'fa-link', Electrical:'fa-bolt', 'Body Parts':'fa-car-side', Safety:'fa-shield-alt', Accessories:'fa-wrench' };
        document.getElementById('posProductsGrid').innerHTML = products.map(p => {
            const inCart = cart[p.id] ? cart[p.id].quantity : 0;
            const imageSrc = getPOSProductImageSrc(p);
            // Ensure all values are safe
            const safeId = parseInt(p.id) || 0;
            const safePrice = parseFloat(p.price) || 0;
            const safeStock = parseInt(p.stock) || 0;
            const safeName = String(p.name || '').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            return `
            <div class="product-btn bg-white dark:bg-gray-800 rounded-xl shadow cursor-pointer border-2 ${inCart > 0 ? 'border-red-500' : 'border-transparent'} hover:border-red-400 p-3 select-none"
                 onclick="addToCart(${safeId},'${escH(safeName)}',${safePrice},${safeStock})">
                <div class="bg-gradient-to-br from-red-500 to-red-700 h-16 rounded-lg flex items-center justify-center mb-2 relative overflow-hidden">
                    ${imageSrc
                        ? `<img src="${imageSrc}" alt="${escA(safeName)}" class="w-full h-full object-cover" onerror="this.remove(); this.parentElement.querySelector('.fallback-icon')?.classList.remove('hidden');">`
                        : ''
                    }
                    <i class="fallback-icon fas ${icons[p.category]||'fa-box'} text-white text-2xl opacity-40 ${imageSrc ? 'hidden' : ''}"></i>
                    ${inCart > 0 ? `<span class="absolute top-1 right-1 w-5 h-5 bg-white text-red-600 rounded-full text-xs font-bold flex items-center justify-center">${inCart}</span>` : ''}
                </div>
                <h4 class="font-bold text-xs text-black dark:text-white leading-tight mb-0.5 line-clamp-2">${safeName}</h4>
                <p class="text-xs text-gray-500">${safeStock} in stock</p>
                <p class="font-bold text-red-600 text-sm">₱${safePrice.toLocaleString('en-PH',{minimumFractionDigits:2})}</p>
            </div>`;
        }).join('');
    } catch (e) {
        console.error('Render error:', e);
        toast('Error rendering products', 'error');
    }
}

function escH(s) { return String(s).replace(/'/g,"\\'"); }
function escA(s) { return String(s || '').replace(/"/g, '&quot;'); }

function normalizeImagePath(path) {
    const value = String(path || '').trim();
    if (!value) return '';
    if (value.startsWith('data:')) return value;
    let url = value;
    if (!url.startsWith('http://') && !url.startsWith('https://') && !url.startsWith('/')) {
        url = `${BASE_URL}/${url.replace(/^\.\//, '')}`;
    }
    const parts = url.split('/');
    const encoded = parts.map((seg, i) => i === 0 ? seg : encodeURIComponent(decodeURIComponent(seg))).join('/');
    return encoded;
}

function getPOSProductImageSrc(product) {
    return normalizeImagePath(product.image_url);
}

function renderPOSPagination() {
    const c = document.getElementById('posPagination');
    if (totalPages <= 1) { c.innerHTML=''; return; }
    let html = `<button onclick="loadPOSProducts(${currentPage-1})" ${currentPage===1?'disabled':''} class="px-2 py-1 border border-gray-300 dark:border-gray-600 rounded text-xs ${currentPage===1?'opacity-40':''}"><i class="fas fa-chevron-left"></i></button>`;
    for (let i=1; i<=totalPages; i++) html += `<button onclick="loadPOSProducts(${i})" class="px-2 py-1 border ${i===currentPage?'bg-red-600 text-white border-red-600':'border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300'} rounded text-xs">${i}</button>`;
    html += `<button onclick="loadPOSProducts(${currentPage+1})" ${currentPage===totalPages?'disabled':''} class="px-2 py-1 border border-gray-300 dark:border-gray-600 rounded text-xs ${currentPage===totalPages?'opacity-40':''}"><i class="fas fa-chevron-right"></i></button>`;
    c.innerHTML = html;
}

function addToCart(id, name, price, stock) {
    id = String(id);
    if (cart[id]) {
        if (cart[id].quantity >= parseInt(stock)) { toast('Maximum stock reached', 'warning'); return; }
        cart[id].quantity++;
    } else {
        cart[id] = { id: String(id), name, price: parseFloat(price), quantity: 1, stock: parseInt(stock) };
    }
    saveCart();
    renderCart();
    loadPOSProducts(currentPage);
    toast(name.substring(0,30) + ' added', 'success');
}

function updateCartQty(id, delta) {
    id = String(id);
    if (!cart[id]) return;
    const newQty = cart[id].quantity + delta;
    if (newQty <= 0) { delete cart[id]; }
    else if (newQty > cart[id].stock) { toast('Insufficient stock', 'warning'); return; }
    else { cart[id].quantity = newQty; }
    saveCart();
    renderCart();
    loadPOSProducts(currentPage);
}

function removeFromCart(id) {
    id = String(id);
    if (!cart[id]) return;
    const name = cart[id].name;
    delete cart[id];
    saveCart();
    renderCart();
    loadPOSProducts(currentPage);
    toast(name.substring(0, 24) + ' removed', 'info');
}

function renderCart() {
    const items = Object.values(cart);
    document.getElementById('cartItemCount').textContent = items.reduce((s,i) => s+i.quantity, 0);

    const cartDiv = document.getElementById('cartItems');
    const emptyDiv = document.getElementById('cartEmpty');

    if (items.length === 0) {
        emptyDiv.classList.remove('hidden');
        cartDiv.innerHTML = '';
        cartDiv.appendChild(emptyDiv);
        updateTotals();
        return;
    }

    emptyDiv.classList.add('hidden');
    cartDiv.innerHTML = items.map(item => {
        const rawId = String(item.id);
        const safeId = rawId.replace(/"/g, '&quot;');
        return `
        <div class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700 rounded-lg mb-2 cart-item" data-id="${safeId}">
            <div class="flex-1 min-w-0">
                <p class="text-xs font-bold text-black dark:text-white truncate">${item.name}</p>
                <p class="text-xs text-gray-500">₱${item.price.toLocaleString('en-PH',{minimumFractionDigits:2})}</p>
            </div>
            <div class="flex items-center gap-1">
                <button type="button" class="qty-btn w-6 h-6 bg-gray-200 dark:bg-gray-600 rounded text-xs font-bold hover:bg-gray-300 dark:hover:bg-gray-500 active:scale-90 transition" data-id="${safeId}" data-delta="-1">-</button>
                <span class="w-6 text-center text-xs font-bold text-black dark:text-white">${item.quantity}</span>
                <button type="button" class="qty-btn w-6 h-6 bg-gray-200 dark:bg-gray-600 rounded text-xs font-bold hover:bg-gray-300 dark:hover:bg-gray-500 active:scale-90 transition" data-id="${safeId}" data-delta="1">+</button>
            </div>
            <div class="text-right ml-1">
                <p class="text-xs font-bold text-red-600">₱${(item.price*item.quantity).toLocaleString('en-PH',{minimumFractionDigits:2})}</p>
                <button type="button" class="delete-btn text-red-400 hover:text-red-600 text-xs active:scale-90 transition" data-id="${safeId}"><i class="fas fa-trash"></i></button>
            </div>
        </div>`;
    }).join('');
    updateTotals();
    updateMobileTotals();
    
    // Update mobile cart badge
    const totalQty = items.reduce((s,i) => s+i.quantity, 0);
    document.getElementById('mobileCartCount').textContent = totalQty;
}

function renderMobileCart() {
    const items = Object.values(cart);
    const mobileCartDiv = document.getElementById('mobileCartItems');
    
    if (items.length === 0) {
        mobileCartDiv.innerHTML = `
            <div class="text-center py-8 text-gray-400">
                <i class="fas fa-shopping-cart text-3xl mb-2 opacity-30"></i>
                <p class="text-sm">Cart is empty</p>
                <p class="text-xs">Click a product to add</p>
            </div>`;
        updateMobileTotals();
        return;
    }
    
    mobileCartDiv.innerHTML = items.map(item => {
        const rawId = String(item.id);
        const safeId = rawId.replace(/"/g, '&quot;');
        return `
        <div class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700 rounded-lg mb-2 cart-item" data-id="${safeId}">
            <div class="flex-1 min-w-0">
                <p class="text-xs font-bold text-black dark:text-white truncate">${item.name}</p>
                <p class="text-xs text-gray-500">₱${item.price.toLocaleString('en-PH',{minimumFractionDigits:2})}</p>
            </div>
            <div class="flex items-center gap-1">
                <button type="button" class="qty-btn w-6 h-6 bg-gray-200 dark:bg-gray-600 rounded text-xs font-bold hover:bg-gray-300 dark:hover:bg-gray-500 active:scale-90 transition" data-id="${safeId}" data-delta="-1">-</button>
                <span class="w-6 text-center text-xs font-bold text-black dark:text-white">${item.quantity}</span>
                <button type="button" class="qty-btn w-6 h-6 bg-gray-200 dark:bg-gray-600 rounded text-xs font-bold hover:bg-gray-300 dark:hover:bg-gray-500 active:scale-90 transition" data-id="${safeId}" data-delta="1">+</button>
            </div>
            <div class="text-right ml-1">
                <p class="text-xs font-bold text-red-600">₱${(item.price*item.quantity).toLocaleString('en-PH',{minimumFractionDigits:2})}</p>
                <button type="button" class="delete-btn text-red-400 hover:text-red-600 text-xs active:scale-90 transition" data-id="${safeId}"><i class="fas fa-trash"></i></button>
            </div>
        </div>`;
    }).join('');
    updateMobileTotals();
}

function updateMobileTotals() {
    const items = Object.values(cart);
    const subtotal = items.reduce((s,i) => s + i.price*i.quantity, 0);
    const total = subtotal;
    const amountPaid = parseFloat(document.getElementById('mobileAmountPaid').value) || 0;
    const change = amountPaid - total;
    const fmt = v => v.toLocaleString('en-PH',{minimumFractionDigits:2});
    document.getElementById('mobileSubtotal').textContent = fmt(subtotal);
    document.getElementById('mobileTotal').textContent = fmt(total);
    document.getElementById('mobileChange').textContent = fmt(Math.max(0, change));
}

function updateTotals() {
    const subtotal = Object.values(cart).reduce((s,i) => s + i.price*i.quantity, 0);
    const total = subtotal;
    const amountPaid = parseFloat(document.getElementById('amountPaid').value) || 0;
    const change = amountPaid - total;
    const fmt = v => v.toLocaleString('en-PH',{minimumFractionDigits:2});
    document.getElementById('subtotal').textContent = fmt(subtotal);
    document.getElementById('totalAmount').textContent = fmt(total);
    document.getElementById('changeDue').textContent = fmt(Math.max(0, change));
}

document.getElementById('amountPaid').addEventListener('input', updateTotals);

document.getElementById('clearBtn').addEventListener('click', () => {
    if (Object.keys(cart).length === 0) { toast('Cart is already empty', 'info'); return; }
    if (!confirm('Clear all items?')) return;
    cart = {};
    saveCart();
    document.getElementById('amountPaid').value = '';
    document.getElementById('customerName').value = '';
    document.getElementById('txnNotes').value = '';
    renderCart();
    loadPOSProducts(currentPage);
    toast('Cart cleared', 'info');
});

document.getElementById('checkoutBtn').addEventListener('click', async () => {
    const btn = document.getElementById('checkoutBtn');
    if (btn.disabled) return;

    const items = Object.values(cart);
    if (items.length === 0) { toast('Cart is empty', 'warning'); return; }

    const subtotal = items.reduce((s,i) => s + i.price*i.quantity, 0);
    const total = subtotal;
    const amountPaid = parseFloat(document.getElementById('amountPaid').value) || 0;
    const paymentMethod = 'cash';

    if (paymentMethod === 'cash' && amountPaid < total) {
        toast('Amount paid is less than total', 'error'); return;
    }

    btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Processing...';

    try {
        const payload = {
            items: items.map(i => ({ product_id: parseInt(i.id, 10), quantity: parseInt(i.quantity, 10) })),
            payment_method: paymentMethod,
            amount_paid: amountPaid,
            discount_amount: 0,
            customer_name: document.getElementById('customerName').value || 'Walk-in Customer',
            notes: document.getElementById('txnNotes').value
        };

        const r = await fetch(`${BASE_URL}/api/pos.php?action=checkout`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        if (!r.ok) {
            let msg = 'Checkout failed';
            try {
                const errJson = await r.json();
                msg = errJson.message || msg;
            } catch (_) {}
            throw new Error(msg);
        }

        const d = await r.json();

        if (d.success) {
            const finalTotal = Number(d.total_amount ?? total);
            const finalChange = Number(d.change_due ?? Math.max(0, amountPaid - finalTotal));
            showReceipt(d.order_id, items, finalTotal, 0, amountPaid, paymentMethod, finalChange);
            cart = {};
            saveCart();
            document.getElementById('amountPaid').value = '';
            document.getElementById('customerName').value = '';
            document.getElementById('txnNotes').value = '';
            renderCart();
            loadPOSProducts(currentPage);
            toast('Checkout successful', 'success');
        } else {
            toast(d.message || 'Checkout failed', 'error');
        }
    } catch(e) {
        toast(e.message || 'Checkout failed. Try again.', 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-check mr-1"></i>Checkout';
    }
});

function showReceipt(orderId, items, total, discount, amountPaid, paymentMethod, changeDue = null) {
    const change = changeDue !== null ? Math.max(0, changeDue) : Math.max(0, amountPaid - total);
    const fmt = v => v.toLocaleString('en-PH',{minimumFractionDigits:2});
    document.getElementById('receiptOrderId').textContent = String(orderId).padStart(5,'0');
    document.getElementById('receiptContent').innerHTML = `
        <p class="font-bold text-center mb-2">Manson Chua Motor Parts</p>
        <p class="text-center text-xs text-gray-500 mb-2">${new Date().toLocaleString('en-PH')}</p>
        <hr class="border-gray-300 mb-2">
        ${items.map(i => `<div class="flex justify-between"><span>${i.name} x${i.quantity}</span><span>₱${fmt(i.price*i.quantity)}</span></div>`).join('')}
        <hr class="border-gray-300 my-2">
                <div class="flex justify-between font-bold"><span>TOTAL</span><span>₱${fmt(total)}</span></div>
        <div class="flex justify-between"><span>Paid (${paymentMethod})</span><span>₱${fmt(amountPaid)}</span></div>
        <div class="flex justify-between"><span>Change</span><span>₱${fmt(change)}</span></div>
        <hr class="border-gray-300 mt-2">
        <p class="text-center text-xs text-gray-500 mt-2">Thank you!</p>`;
    document.getElementById('receiptModal').classList.remove('hidden');
}

function closeReceipt() { document.getElementById('receiptModal').classList.add('hidden'); }

document.getElementById('posSearch').addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => loadPOSProducts(1), 400);
});

async function logout() {
    if (!confirm('Logout?')) return;
    await fetch(`${BASE_URL}/api/auth.php?action=logout`, { method: 'POST' });
    window.location.href = '/index.php';
}

document.addEventListener('DOMContentLoaded', () => {
    loadCart();
    loadPOSProducts();
    renderCart();
    renderMobileCart();
    
    // Event delegation for desktop cart buttons
    document.getElementById('cartItems').addEventListener('click', (e) => {
        const btn = e.target.closest('.qty-btn, .delete-btn');
        if (!btn) return;
        
        e.preventDefault();
        e.stopPropagation();
        const id = String(btn.getAttribute('data-id'));
        
        if (btn.classList.contains('qty-btn')) {
            const delta = parseInt(btn.getAttribute('data-delta'), 10);
            updateCartQty(id, delta);
        } else if (btn.classList.contains('delete-btn')) {
            removeFromCart(id);
        }
    });
    
    // Mobile Cart Toggle
    const cartPanel = document.getElementById('cartPanel');
    const cartOverlay = document.getElementById('cartOverlay');
    const mobileCartToggle = document.getElementById('mobileCartToggle');
    const closeCart = document.getElementById('closeCart');
    
    function openMobileCart() {
        cartPanel.classList.add('active');
        cartOverlay.classList.add('active');
        renderMobileCart();
    }
    
    function closeMobileCart() {
        cartPanel.classList.remove('active');
        cartOverlay.classList.remove('active');
    }
    
    mobileCartToggle.addEventListener('click', openMobileCart);
    closeCart.addEventListener('click', closeMobileCart);
    cartOverlay.addEventListener('click', closeMobileCart);
    
    // Event delegation for mobile cart
    document.getElementById('mobileCartItems').addEventListener('click', (e) => {
        const btn = e.target.closest('.qty-btn, .delete-btn');
        if (!btn) return;
        
        e.preventDefault();
        e.stopPropagation();
        const id = String(btn.getAttribute('data-id'));
        
        if (btn.classList.contains('qty-btn')) {
            const delta = parseInt(btn.getAttribute('data-delta'), 10);
            updateCartQty(id, delta);
        } else if (btn.classList.contains('delete-btn')) {
            removeFromCart(id);
        }
    });
    
    // Mobile amount paid listener
    document.getElementById('mobileAmountPaid').addEventListener('input', updateMobileTotals);
    
    // Mobile clear button
    document.getElementById('mobileClearBtn').addEventListener('click', () => {
        if (Object.keys(cart).length === 0) { toast('Cart is already empty', 'info'); return; }
        if (!confirm('Clear all items?')) return;
        cart = {};
        saveCart();
        document.getElementById('amountPaid').value = '';
        document.getElementById('mobileAmountPaid').value = '';
        document.getElementById('customerName').value = '';
        document.getElementById('txnNotes').value = '';
        renderCart();
        renderMobileCart();
        loadPOSProducts(currentPage);
        toast('Cart cleared', 'info');
    });
    
    // Mobile checkout button
    document.getElementById('mobileCheckoutBtn').addEventListener('click', () => {
        // Sync mobile amount paid to desktop for processing
        const mobilePaid = document.getElementById('mobileAmountPaid').value;
        if (mobilePaid) {
            document.getElementById('amountPaid').value = mobilePaid;
        }
        document.getElementById('checkoutBtn').click();
        closeMobileCart();
    });
});

window.updateCartQty = updateCartQty;
window.removeFromCart = removeFromCart;
</script>
</body>
</html>
