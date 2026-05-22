<?php
require_once '../../config/db.php';
$isLoggedIn = checkSession();
$isCustomer = $isLoggedIn && $_SESSION['user_type'] === 'customer';
$userName = $isLoggedIn ? $_SESSION['user_name'] : '';
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - Manson Chua Motor Parts</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../../css/main.css" rel="stylesheet">
    <style>
        .product-card { transition: all 0.3s ease; }
        .product-card:hover { transform: translateY(-4px); }
        .badge { display: inline-flex; align-items: center; gap: 4px; padding: 3px 10px; border-radius: 999px; font-size: 0.72rem; font-weight: 700; }
        .badge-success { background-color: #10b981; color: white; }
        .badge-warning { background-color: #f59e0b; color: white; }
        .badge-danger  { background-color: #ef4444; color: white; }
        .filter-active { background-color: #dc2626 !important; color: white !important; }
        .cart-badge { position: absolute; top: -6px; right: -6px; background: #dc2626; color: white; border-radius: 999px; min-width: 18px; height: 18px; font-size: 11px; font-weight: 700; display: flex; align-items: center; justify-content: center; }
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
        <a href="../../index.php" class="flex items-center gap-2 hover:opacity-80 transition">
            <div class="bg-red-600 text-white p-2 rounded-lg font-bold"><i class="fas fa-motorcycle"></i></div>
            <span class="font-bold text-black dark:text-white hidden sm:block">Manson Chua</span>
        </a>

        <div class="flex items-center gap-3">
            <?php if ($isCustomer): ?>
            <a href="../customer/dashboard.php" class="relative p-2 text-gray-700 dark:text-white hover:text-red-600 transition" title="My Account">
                <i class="fas fa-user-circle text-xl"></i>
            </a>
            <a href="../customer/cart.php" class="relative p-2 text-gray-700 dark:text-white hover:text-red-600 transition" title="Cart" id="cartNavBtn">
                <i class="fas fa-shopping-cart text-xl"></i>
                <span id="cartBadge" class="cart-badge hidden">0</span>
            </a>
            <?php else: ?>
            <a href="login.php" class="px-4 py-2 border-2 border-gray-300 dark:border-gray-600 text-gray-700 dark:text-white rounded-lg hover:border-red-600 transition text-sm font-medium">
                <i class="fas fa-user mr-1"></i>Login
            </a>
            <?php endif; ?>
            <a href="../../index.php" class="text-gray-600 dark:text-gray-400 hover:text-red-600 transition text-sm font-medium">
                <i class="fas fa-arrow-left mr-1"></i>Back
            </a>
        </div>
    </div>
</nav>

<!-- Page Header -->
<section class="bg-gradient-to-r from-red-600 to-red-800 text-white py-10 px-4">
    <div class="max-w-7xl mx-auto text-center">
        <h1 class="text-4xl md:text-5xl font-bold mb-2">Product Catalog</h1>
        <p class="text-red-100">Browse our complete selection of premium motorcycle parts</p>
    </div>
</section>

<!-- Main Content -->
<div class="max-w-7xl mx-auto px-4 py-8">
    <div class="grid lg:grid-cols-4 gap-8">

        <!-- Sidebar Filters -->
        <div class="lg:col-span-1">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-5 sticky top-20">
                <div class="flex justify-between items-center mb-5">
                    <h2 class="text-lg font-bold text-black dark:text-white flex items-center gap-2">
                        <i class="fas fa-filter text-red-600"></i> Filters
                    </h2>
                    <button id="resetFilters" class="text-sm text-red-600 hover:underline font-medium">Reset All</button>
                </div>

                <!-- Search -->
                <div class="mb-5">
                    <label class="block text-gray-700 dark:text-gray-300 font-semibold mb-2 text-sm">Search</label>
                    <div class="relative">
                        <i class="fas fa-search absolute left-3 top-2.5 text-gray-400 text-sm"></i>
                        <input type="text" id="productSearch" placeholder="Search products..."
                               class="w-full pl-9 pr-4 py-2 text-sm border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500 transition">
                    </div>
                </div>

                <!-- Category -->
                <div class="mb-5">
                    <h3 class="font-bold text-gray-800 dark:text-white mb-2 text-sm uppercase tracking-wide">Category</h3>
                    <div class="space-y-1.5" id="categoryFilters">
                        <!-- Loaded dynamically -->
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" value="Engines" data-filter="category" class="w-4 h-4 accent-red-600">
                            <span class="text-gray-700 dark:text-gray-300 text-sm">Engines</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" value="Brakes" data-filter="category" class="w-4 h-4 accent-red-600">
                            <span class="text-gray-700 dark:text-gray-300 text-sm">Brakes</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" value="Tires" data-filter="category" class="w-4 h-4 accent-red-600">
                            <span class="text-gray-700 dark:text-gray-300 text-sm">Tires</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" value="Chains" data-filter="category" class="w-4 h-4 accent-red-600">
                            <span class="text-gray-700 dark:text-gray-300 text-sm">Chains</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" value="Electrical" data-filter="category" class="w-4 h-4 accent-red-600">
                            <span class="text-gray-700 dark:text-gray-300 text-sm">Electrical</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" value="Body Parts" data-filter="category" class="w-4 h-4 accent-red-600">
                            <span class="text-gray-700 dark:text-gray-300 text-sm">Body Parts</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" value="Safety" data-filter="category" class="w-4 h-4 accent-red-600">
                            <span class="text-gray-700 dark:text-gray-300 text-sm">Safety</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" value="Accessories" data-filter="category" class="w-4 h-4 accent-red-600">
                            <span class="text-gray-700 dark:text-gray-300 text-sm">Accessories</span>
                        </label>
                    </div>
                </div>

                <!-- Price Range -->
                <div class="mb-5">
                    <h3 class="font-bold text-gray-800 dark:text-white mb-2 text-sm uppercase tracking-wide">Price Range</h3>
                    <div class="space-y-1.5">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="price" value="" data-filter="price" class="w-4 h-4 accent-red-600" checked>
                            <span class="text-gray-700 dark:text-gray-300 text-sm">All Prices</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="price" value="0-500" data-filter="price" class="w-4 h-4 accent-red-600">
                            <span class="text-gray-700 dark:text-gray-300 text-sm">Under ₱500</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="price" value="500-2000" data-filter="price" class="w-4 h-4 accent-red-600">
                            <span class="text-gray-700 dark:text-gray-300 text-sm">₱500 – ₱2,000</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="price" value="2000-8000" data-filter="price" class="w-4 h-4 accent-red-600">
                            <span class="text-gray-700 dark:text-gray-300 text-sm">₱2,000 – ₱8,000</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="price" value="8000+" data-filter="price" class="w-4 h-4 accent-red-600">
                            <span class="text-gray-700 dark:text-gray-300 text-sm">₱8,000+</span>
                        </label>
                    </div>
                </div>

                <!-- Availability -->
                <div class="mb-5">
                    <h3 class="font-bold text-gray-800 dark:text-white mb-2 text-sm uppercase tracking-wide">Availability</h3>
                    <div class="space-y-1.5">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" value="in-stock" data-filter="stock" class="w-4 h-4 accent-red-600">
                            <span class="text-gray-700 dark:text-gray-300 text-sm">In Stock (10+)</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" value="low-stock" data-filter="stock" class="w-4 h-4 accent-red-600">
                            <span class="text-gray-700 dark:text-gray-300 text-sm">Low Stock (1–10)</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" value="out-of-stock" data-filter="stock" class="w-4 h-4 accent-red-600">
                            <span class="text-gray-700 dark:text-gray-300 text-sm">Out of Stock</span>
                        </label>
                    </div>
                </div>

                <!-- Condition -->
                <div class="mb-5">
                    <h3 class="font-bold text-gray-800 dark:text-white mb-2 text-sm uppercase tracking-wide">Condition</h3>
                    <div class="space-y-1.5">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" value="new" data-filter="condition" class="w-4 h-4 accent-red-600">
                            <span class="text-gray-700 dark:text-gray-300 text-sm">New</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" value="used" data-filter="condition" class="w-4 h-4 accent-red-600">
                            <span class="text-gray-700 dark:text-gray-300 text-sm">Used</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" value="refurbished" data-filter="condition" class="w-4 h-4 accent-red-600">
                            <span class="text-gray-700 dark:text-gray-300 text-sm">Refurbished</span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <!-- Products Area -->
        <div class="lg:col-span-3">
            <!-- Toolbar -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-6 bg-white dark:bg-gray-800 rounded-xl p-4 shadow">
                <p class="text-gray-600 dark:text-gray-400 text-sm">
                    Showing <span id="productCount" class="font-bold text-red-600">0</span> products
                    <span id="pageInfo" class="ml-2 text-xs"></span>
                </p>
                <select id="sortOptions" class="px-3 py-2 text-sm border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500">
                    <option value="newest">Newest First</option>
                    <option value="price-low">Price: Low to High</option>
                    <option value="price-high">Price: High to Low</option>
                    <option value="popular">Most Popular</option>
                    <option value="name-asc">Name A-Z</option>
                </select>
            </div>

            <!-- Loading -->
            <div id="loadingState" class="text-center py-16">
                <i class="fas fa-spinner fa-spin text-red-600 text-4xl mb-4"></i>
                <p class="text-gray-500">Loading products...</p>
            </div>

            <!-- Products Grid -->
            <div id="productsGrid" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-5 hidden"></div>

            <!-- Empty State -->
            <div id="emptyState" class="hidden text-center py-16">
                <i class="fas fa-search text-gray-300 text-5xl mb-4"></i>
                <p class="text-gray-500 text-lg font-medium">No products found</p>
                <p class="text-gray-400 text-sm">Try adjusting your filters</p>
            </div>

            <!-- Pagination -->
            <div id="paginationContainer" class="flex justify-center items-center gap-2 mt-8 flex-wrap"></div>
        </div>
    </div>
</div>

<!-- Product Detail Modal -->
<div id="productModal" class="hidden fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto">
        <div class="p-6">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <span id="modalCategory" class="text-xs bg-red-100 text-red-700 px-3 py-1 rounded-full font-semibold"></span>
                </div>
                <button onclick="closeModal('productModal')" class="text-gray-400 hover:text-red-600 text-xl"><i class="fas fa-times"></i></button>
            </div>
            <div class="rounded-xl overflow-hidden border border-gray-200 dark:border-gray-700 mb-4 h-44 bg-gray-100 dark:bg-gray-900">
                <img id="modalImage" src="" alt="Product image" class="w-full h-full object-cover">
            </div>
            <h2 id="modalName" class="text-2xl font-bold text-black dark:text-white mb-2"></h2>
            <p id="modalDesc" class="text-gray-500 dark:text-gray-400 text-sm mb-4"></p>
            <div class="grid grid-cols-2 gap-3 mb-4 text-sm">
                <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-3">
                    <p class="text-gray-500 text-xs">Brand</p>
                    <p id="modalBrand" class="font-bold text-black dark:text-white"></p>
                </div>
                <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-3">
                    <p class="text-gray-500 text-xs">Condition</p>
                    <p id="modalCondition" class="font-bold text-black dark:text-white capitalize"></p>
                </div>
                <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-3">
                    <p class="text-gray-500 text-xs">Stock</p>
                    <p id="modalStock" class="font-bold"></p>
                </div>
                <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-3">
                    <p class="text-gray-500 text-xs">Category</p>
                    <p id="modalCatDetail" class="font-bold text-black dark:text-white"></p>
                </div>
            </div>
            <div class="flex items-center justify-between mb-5">
                <p id="modalPrice" class="text-4xl font-bold text-red-600"></p>
                <div class="flex items-center gap-2">
                    <button onclick="decreaseModalQty()" class="px-3 py-1.5 bg-gray-200 dark:bg-gray-600 rounded-lg font-bold text-lg">-</button>
                    <input type="number" id="modalQty" value="1" min="1" class="w-14 text-center border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg py-1 focus:outline-none focus:border-red-500">
                    <button onclick="increaseModalQty()" class="px-3 py-1.5 bg-gray-200 dark:bg-gray-600 rounded-lg font-bold text-lg">+</button>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <button id="modalAddCartBtn" onclick="modalAddToCart()" class="px-4 py-3 bg-red-600 hover:bg-red-700 text-white rounded-lg font-bold transition flex items-center justify-center gap-2">
                    <i class="fas fa-cart-plus"></i> Add to Cart
                </button>
                <button id="modalReserveBtn" onclick="modalReserve()" class="px-4 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-bold transition flex items-center justify-center gap-2">
                    <i class="fas fa-calendar"></i> Reserve
                </button>
            </div>
            <a id="modalViewFull" href="#" class="block text-center text-red-600 hover:underline text-sm mt-3 font-medium">
                View Full Details →
            </a>
        </div>
    </div>
</div>

<!-- Footer -->
<footer class="bg-black text-white py-8 px-4 mt-12">
    <div class="max-w-7xl mx-auto text-center text-gray-400 text-sm">
        <p>&copy; 2024 Manson Chua Motor Parts. All rights reserved.</p>
    </div>
</footer>

<script>
const IS_CUSTOMER = <?php echo $isCustomer ? 'true' : 'false'; ?>;
const BASE_URL = '';

// State
let currentPage = 1;
let totalPages = 1;
let totalProducts = 0;
let currentFilters = { search: '', categories: [], price: '', stocks: [], conditions: [], sort: 'newest' };
let debounceTimer = null;
let currentModalProduct = null;

// Debounce helper
function debounce(fn, ms) {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(fn, ms);
}

// Toast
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

// Cart badge update
async function updateCartBadge() {
    if (!IS_CUSTOMER) return;
    try {
        const r = await fetch(`${BASE_URL}/api/cart.php?action=count`);
        const d = await r.json();
        const badge = document.getElementById('cartBadge');
        if (d.success && d.count > 0) {
            badge.textContent = d.count > 99 ? '99+' : d.count;
            badge.classList.remove('hidden');
        } else {
            badge.classList.add('hidden');
        }
    } catch(e) {}
}

// Fetch products from API
async function fetchProducts() {
    document.getElementById('loadingState').classList.remove('hidden');
    document.getElementById('productsGrid').classList.add('hidden');
    document.getElementById('emptyState').classList.add('hidden');

    const params = new URLSearchParams({ action: 'list', page: currentPage, per_page: 12, sort: currentFilters.sort, include_out_of_stock: '1' });
    if (currentFilters.search) params.set('search', currentFilters.search);
    if (currentFilters.categories.length === 1) params.set('category', currentFilters.categories[0]);
    if (currentFilters.price) {
        const [mn, mx] = currentFilters.price.split('-');
        if (mn) params.set('price_min', mn);
        if (mx && mx !== '+') params.set('price_max', mx);
    }
    if (currentFilters.stocks.length === 1) params.set('stock', currentFilters.stocks[0]);
    if (currentFilters.conditions.length === 1) params.set('condition', currentFilters.conditions[0]);

    try {
        const r = await fetch(`${BASE_URL}/api/products.php?${params}`);
        const data = await r.json();

        document.getElementById('loadingState').classList.add('hidden');

        if (data.success) {
            totalPages = data.total_pages;
            totalProducts = data.total;
            renderProducts(data.data);
            renderPagination();
            document.getElementById('productCount').textContent = data.total;
            document.getElementById('pageInfo').textContent = data.total > 0 ? `(Page ${data.page} of ${data.total_pages})` : '';
        } else {
            document.getElementById('emptyState').classList.remove('hidden');
        }
    } catch(e) {
        document.getElementById('loadingState').classList.add('hidden');
        document.getElementById('emptyState').classList.remove('hidden');
        console.error('Fetch error:', e);
    }
}

function getStockBadge(stock) {
    if (stock > 10) return `<span class="badge badge-success"><i class="fas fa-check-circle"></i>In Stock (${stock})</span>`;
    if (stock > 0) return `<span class="badge badge-warning"><i class="fas fa-exclamation-triangle"></i>Low Stock (${stock})</span>`;
    return `<span class="badge badge-danger"><i class="fas fa-times-circle"></i>Out of Stock</span>`;
}

function getCategoryIcon(cat) {
    const icons = { Engines: 'fa-cog', Brakes: 'fa-circle-dot', Tires: 'fa-circle', Chains: 'fa-link', Electrical: 'fa-bolt', 'Body Parts': 'fa-car-side', Safety: 'fa-helmet-safety', Accessories: 'fa-wrench' };
    return icons[cat] || 'fa-box';
}

function normalizeImagePath(path) {
    const value = String(path || '').trim();
    if (!value) return '';
    if (value.startsWith('data:')) return value;
    let url = value;
    if (!url.startsWith('http://') && !url.startsWith('https://') && !url.startsWith('/')) {
        url = `${BASE_URL}/${url.replace(/^\.\//, '')}`;
    }
    // Encode each path segment to handle special chars (parentheses, spaces, em dashes)
    const parts = url.split('/');
    const encoded = parts.map((seg, i) => i === 0 ? seg : encodeURIComponent(decodeURIComponent(seg))).join('/');
    return encoded;
}

function detectPartType(product) {
    const haystack = `${product.name || ''} ${product.category || ''} ${product.brand || ''}`.toLowerCase();
    if (haystack.includes('spark') || haystack.includes('plug') || haystack.includes('ignition') || haystack.includes('cdi')) return 'electrical';
    if (haystack.includes('brake') || haystack.includes('pad') || haystack.includes('disc') || haystack.includes('rotor')) return 'brake';
    if (haystack.includes('tire') || haystack.includes('tyre') || haystack.includes('wheel') || haystack.includes('rim')) return 'tire';
    if (haystack.includes('chain') || haystack.includes('sprocket')) return 'chain';
    if (haystack.includes('oil') || haystack.includes('lubricant') || haystack.includes('filter')) return 'oil';
    if (haystack.includes('battery') || haystack.includes('fuse') || haystack.includes('relay')) return 'battery';
    if (haystack.includes('engine') || haystack.includes('piston') || haystack.includes('cylinder') || haystack.includes('clutch')) return 'engine';
    return 'part';
}

function partSvgDataUri(product) {
    const type = detectPartType(product);
    const title = String(product.name || 'Motor Part').slice(0, 28).toUpperCase();
    const category = String(product.category || 'PARTS').slice(0, 18).toUpperCase();

    const art = {
        electrical: '<rect x="118" y="58" width="84" height="86" rx="10" fill="#f8fafc"/><rect x="145" y="40" width="30" height="26" rx="3" fill="#f8fafc"/><path d="M132 90l20-16-10 22h16l-20 18 8-20h-14z" fill="#dc2626"/>',
        brake: '<circle cx="160" cy="100" r="48" fill="#e2e8f0"/><circle cx="160" cy="100" r="18" fill="#94a3b8"/><rect x="104" y="82" width="22" height="36" rx="5" fill="#dc2626"/><circle cx="160" cy="100" r="38" stroke="#475569" stroke-width="5" fill="none"/>',
        tire: '<circle cx="160" cy="100" r="56" fill="#111827"/><circle cx="160" cy="100" r="30" fill="#cbd5e1"/><circle cx="160" cy="100" r="6" fill="#475569"/>',
        chain: '<g fill="none" stroke="#f8fafc" stroke-width="10"><ellipse cx="128" cy="100" rx="26" ry="18"/><ellipse cx="160" cy="100" rx="26" ry="18"/><ellipse cx="192" cy="100" rx="26" ry="18"/></g>',
        oil: '<rect x="120" y="56" width="82" height="88" rx="10" fill="#f8fafc"/><path d="M202 74l18 10v34l-18 10z" fill="#e2e8f0"/><path d="M155 76c10 14 22 24 22 36a22 22 0 1 1-44 0c0-12 12-22 22-36z" fill="#dc2626"/>',
        battery: '<rect x="108" y="62" width="104" height="76" rx="8" fill="#f8fafc"/><rect x="122" y="52" width="18" height="12" rx="2" fill="#cbd5e1"/><rect x="180" y="52" width="18" height="12" rx="2" fill="#cbd5e1"/><rect x="130" y="92" width="18" height="6" rx="2" fill="#dc2626"/><rect x="136" y="86" width="6" height="18" rx="2" fill="#dc2626"/><rect x="170" y="92" width="18" height="6" rx="2" fill="#475569"/>',
        engine: '<rect x="104" y="64" width="112" height="70" rx="12" fill="#e2e8f0"/><rect x="118" y="50" width="24" height="18" rx="4" fill="#cbd5e1"/><rect x="178" y="50" width="24" height="18" rx="4" fill="#cbd5e1"/><circle cx="142" cy="98" r="10" fill="#94a3b8"/><circle cx="178" cy="98" r="10" fill="#94a3b8"/>',
        part: '<rect x="112" y="58" width="96" height="86" rx="12" fill="#f8fafc"/><path d="M124 112h72" stroke="#cbd5e1" stroke-width="8"/><circle cx="142" cy="86" r="10" fill="#dc2626"/><circle cx="178" cy="86" r="10" fill="#dc2626"/>'
    };

    const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="640" height="420" viewBox="0 0 320 210" role="img" aria-label="${title}">
        <defs>
            <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0%" stop-color="#0f172a"/>
                <stop offset="100%" stop-color="#1e293b"/>
            </linearGradient>
        </defs>
        <rect width="320" height="210" fill="url(#bg)"/>
        <rect x="14" y="14" width="292" height="182" rx="16" fill="none" stroke="#334155" stroke-width="2"/>
        ${art[type] || art.part}
        <text x="20" y="178" fill="#f8fafc" font-size="11" font-family="Arial, Helvetica, sans-serif" font-weight="700">${category}</text>
        <text x="20" y="194" fill="#cbd5e1" font-size="10" font-family="Arial, Helvetica, sans-serif">${title}</text>
    </svg>`;

    return 'data:image/svg+xml;utf8,' + encodeURIComponent(svg);
}

function getProductImageSrc(product) {
    const dbImage = normalizeImagePath(product.image_url);
    return dbImage || partSvgDataUri(product);
}

function renderProducts(products) {
    const grid = document.getElementById('productsGrid');
    if (!products || products.length === 0) {
        grid.classList.add('hidden');
        document.getElementById('emptyState').classList.remove('hidden');
        return;
    }
    grid.innerHTML = products.map(p => {
        const outOfStock = parseInt(p.stock) === 0;
        const productImage = getProductImageSrc(p);
        return `
        <div class="product-card bg-white dark:bg-gray-800 rounded-xl shadow hover:shadow-xl overflow-hidden border border-gray-100 dark:border-gray-700">
            <div class="relative h-44 overflow-hidden cursor-pointer bg-slate-900" onclick="openModal(${p.id})">
                <img src="${productImage}" alt="${String(p.name || 'Product image').replace(/"/g, '&quot;')}" class="w-full h-full object-cover">
                <div class="absolute top-3 left-3 flex flex-col gap-1">
                    ${outOfStock ? '<span class="bg-gray-800 text-white text-xs px-2 py-0.5 rounded-full font-semibold">Out of Stock</span>' : ''}
                    ${parseInt(p.stock) > 0 && parseInt(p.stock) <= 10 ? '<span class="bg-yellow-500 text-white text-xs px-2 py-0.5 rounded-full font-semibold">Low Stock</span>' : ''}
                </div>
            </div>
            <div class="p-4">
                <p class="text-xs text-red-600 font-semibold mb-1 uppercase">${p.category || ''} · ${p.brand || ''}</p>
                <h3 class="font-bold text-gray-900 dark:text-white text-sm mb-1 leading-tight line-clamp-2">${p.name}</h3>
                <p class="text-gray-500 dark:text-gray-400 text-xs mb-2 line-clamp-1">${p.description || ''}</p>
                <div class="mb-3">${getStockBadge(p.stock)}</div>
                <p class="text-2xl font-bold text-red-600 mb-3">₱${parseFloat(p.price).toLocaleString('en-PH', {minimumFractionDigits:2})}</p>
                <div class="grid grid-cols-3 gap-1.5">
                    <button onclick="quickAddToCart(${p.id},'${escapeHtml(p.name)}',${p.price},${p.stock})"
                            class="col-span-1 py-2 ${outOfStock ? 'bg-gray-200 text-gray-400 cursor-not-allowed' : 'bg-red-600 hover:bg-red-700 text-white cursor-pointer'} rounded-lg text-xs font-bold transition flex items-center justify-center"
                            ${outOfStock ? 'disabled' : ''} title="${outOfStock ? 'Out of Stock' : 'Add to Cart'}">
                        <i class="fas fa-cart-plus"></i>
                    </button>
                    <button onclick="quickReserve(${p.id},'${escapeHtml(p.name)}',${p.price},${p.stock})"
                            class="col-span-1 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold transition flex items-center justify-center"
                            title="Reserve / Pre-order">
                        <i class="fas fa-calendar"></i>
                    </button>
                    <button onclick="openModal(${p.id})"
                            class="col-span-1 py-2 border-2 border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:border-red-500 rounded-lg text-xs font-bold transition flex items-center justify-center"
                            title="View Details">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>
        </div>`;
    }).join('');
    grid.classList.remove('hidden');
}

function escapeHtml(str) {
    return String(str).replace(/'/g, "\\'").replace(/"/g, '&quot;');
}

function renderPagination() {
    const container = document.getElementById('paginationContainer');
    if (totalPages <= 1) { container.innerHTML = ''; return; }

    let html = '';
    // Prev
    html += `<button onclick="goToPage(${currentPage-1})" ${currentPage===1?'disabled':''} 
             class="px-3 py-2 rounded-lg border-2 ${currentPage===1 ? 'border-gray-200 text-gray-300 cursor-not-allowed' : 'border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:border-red-500'} transition text-sm">
             <i class="fas fa-chevron-left"></i></button>`;

    // Page numbers (show up to 7 pages with ellipsis)
    let startPage = Math.max(1, currentPage - 3);
    let endPage = Math.min(totalPages, currentPage + 3);
    if (startPage > 1) html += `<button onclick="goToPage(1)" class="px-3 py-2 rounded-lg border-2 border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:border-red-500 transition text-sm">1</button>`;
    if (startPage > 2) html += `<span class="px-2 py-2 text-gray-400">...</span>`;

    for (let i = startPage; i <= endPage; i++) {
        const active = i === currentPage ? 'bg-red-600 text-white border-red-600' : 'border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:border-red-500';
        html += `<button onclick="goToPage(${i})" class="px-3 py-2 rounded-lg border-2 ${active} transition text-sm font-medium">${i}</button>`;
    }

    if (endPage < totalPages - 1) html += `<span class="px-2 py-2 text-gray-400">...</span>`;
    if (endPage < totalPages) html += `<button onclick="goToPage(${totalPages})" class="px-3 py-2 rounded-lg border-2 border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:border-red-500 transition text-sm">${totalPages}</button>`;

    // Next
    html += `<button onclick="goToPage(${currentPage+1})" ${currentPage===totalPages?'disabled':''} 
             class="px-3 py-2 rounded-lg border-2 ${currentPage===totalPages ? 'border-gray-200 text-gray-300 cursor-not-allowed' : 'border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:border-red-500'} transition text-sm">
             <i class="fas fa-chevron-right"></i></button>`;

    container.innerHTML = html;
}

function goToPage(page) {
    if (page < 1 || page > totalPages) return;
    currentPage = page;
    window.scrollTo({ top: 0, behavior: 'smooth' });
    fetchProducts();
}

// Product Modal
let allProductsCache = {};
async function openModal(productId) {
    try {
        let product = allProductsCache[productId];
        if (!product) {
            const r = await fetch(`${BASE_URL}/api/products.php?action=single&id=${productId}`);
            const d = await r.json();
            if (!d.success) { toast('Product not found', 'error'); return; }
            product = d.data;
            allProductsCache[productId] = product;
        }
        currentModalProduct = product;
        document.getElementById('modalName').textContent = product.name;
        document.getElementById('modalDesc').textContent = product.description || 'Premium motorcycle part';
        document.getElementById('modalCategory').textContent = product.category;
        document.getElementById('modalBrand').textContent = product.brand || 'Generic';
        document.getElementById('modalCondition').textContent = product.condition_type || 'new';
        document.getElementById('modalCatDetail').textContent = product.category;
        document.getElementById('modalPrice').textContent = '₱' + parseFloat(product.price).toLocaleString('en-PH', {minimumFractionDigits:2});
        document.getElementById('modalImage').src = getProductImageSrc(product);
        document.getElementById('modalImage').alt = product.name || 'Product image';
        const stockEl = document.getElementById('modalStock');
        stockEl.innerHTML = getStockBadge(product.stock);
        document.getElementById('modalQty').value = 1;
        document.getElementById('modalQty').max = product.stock || 1;
        document.getElementById('modalViewFull').href = `${BASE_URL}/pages/customer/product-detail.php?id=${productId}`;
        const outOfStock = parseInt(product.stock) === 0;
        document.getElementById('modalAddCartBtn').disabled = outOfStock;
        document.getElementById('modalAddCartBtn').className = `px-4 py-3 ${outOfStock ? 'bg-gray-300 text-gray-500 cursor-not-allowed' : 'bg-red-600 hover:bg-red-700 text-white'} rounded-lg font-bold transition flex items-center justify-center gap-2`;
        document.getElementById('productModal').classList.remove('hidden');
    } catch(e) { toast('Error loading product', 'error'); }
}

function closeModal(id) { document.getElementById(id).classList.add('hidden'); }
function decreaseModalQty() {
    const i = document.getElementById('modalQty');
    if (parseInt(i.value) > 1) i.value = parseInt(i.value) - 1;
}
function increaseModalQty() {
    const i = document.getElementById('modalQty');
    const max = parseInt(i.max) || 999;
    if (parseInt(i.value) < max) i.value = parseInt(i.value) + 1;
}

async function modalAddToCart() {
    if (!currentModalProduct) return;
    const qty = parseInt(document.getElementById('modalQty').value) || 1;
    await addToCartById(currentModalProduct.id, currentModalProduct.name, qty);
}

async function modalReserve() {
    if (!currentModalProduct) return;
    const qty = parseInt(document.getElementById('modalQty').value) || 1;
    doReserve(currentModalProduct.id, currentModalProduct.name, qty);
}

async function quickAddToCart(productId, productName, price, stock) {
    if (parseInt(stock) === 0) { toast('Out of stock', 'error'); return; }
    await addToCartById(productId, productName, 1);
}

async function addToCartById(productId, productName, qty) {
    if (!IS_CUSTOMER) {
        toast('Please login to add to cart', 'info');
        setTimeout(() => window.location.href = `${BASE_URL}/pages/public/login.php`, 1500);
        return;
    }
    try {
        const r = await fetch(`${BASE_URL}/api/cart.php?action=add`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ product_id: productId, quantity: qty })
        });
        const d = await r.json();
        if (d.success) {
            toast(d.message, 'success');
            updateCartBadge();
            closeModal('productModal');
        } else {
            toast(d.message, 'error');
        }
    } catch(e) { toast('Error adding to cart', 'error'); }
}

function quickReserve(productId, productName, price, stock) {
    doReserve(productId, productName, 1);
}

function doReserve(productId, productName, qty) {
    if (!IS_CUSTOMER) {
        toast('Please login to reserve items', 'info');
        setTimeout(() => window.location.href = `${BASE_URL}/pages/public/login.php`, 1500);
        return;
    }
    // Store pre-order in sessionStorage and redirect
    const reserveData = { items: [{ product_id: productId, name: productName, quantity: qty }] };
    sessionStorage.setItem('reserveItems', JSON.stringify(reserveData));
    closeModal('productModal');
    window.location.href = `${BASE_URL}/pages/customer/reservation.php`;
}

// Filters
function collectFilters() {
    currentFilters.search = document.getElementById('productSearch').value.trim();
    currentFilters.categories = Array.from(document.querySelectorAll('[data-filter="category"]:checked')).map(e => e.value);
    const priceEl = document.querySelector('[data-filter="price"]:checked');
    currentFilters.price = priceEl ? priceEl.value : '';
    currentFilters.stocks = Array.from(document.querySelectorAll('[data-filter="stock"]:checked')).map(e => e.value);
    currentFilters.conditions = Array.from(document.querySelectorAll('[data-filter="condition"]:checked')).map(e => e.value);
    currentFilters.sort = document.getElementById('sortOptions').value;
    currentPage = 1;
}

function applyFilters() { collectFilters(); fetchProducts(); }

function resetFilters() {
    document.getElementById('productSearch').value = '';
    document.querySelectorAll('[data-filter]').forEach(el => { if (el.type === 'checkbox') el.checked = false; if (el.type === 'radio' && el.value === '') el.checked = true; });
    document.getElementById('sortOptions').value = 'newest';
    currentFilters = { search: '', categories: [], price: '', stocks: [], conditions: [], sort: 'newest' };
    currentPage = 1;
    fetchProducts();
    toast('Filters reset', 'info');
}

// Event listeners
document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('productSearch').addEventListener('input', () => debounce(applyFilters, 400));
    document.querySelectorAll('[data-filter]').forEach(el => el.addEventListener('change', applyFilters));
    document.getElementById('sortOptions').addEventListener('change', applyFilters);
    document.getElementById('resetFilters').addEventListener('click', resetFilters);
    document.getElementById('productModal').addEventListener('click', e => { if (e.target === e.currentTarget) closeModal('productModal'); });

    fetchProducts();
    if (IS_CUSTOMER) updateCartBadge();
});
</script>
</body>
</html>
