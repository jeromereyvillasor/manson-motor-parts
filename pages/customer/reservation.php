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
    <title>Reserve / Pre-Order - Manson Chua Motor Parts</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../../css/main.css" rel="stylesheet">
    <style>
        .toast-container { position: fixed; bottom: 1.5rem; right: 1.5rem; z-index: 9999; display: flex; flex-direction: column; gap: 8px; }
        .toast { padding: 12px 20px; border-radius: 8px; color: white; font-weight: 600; box-shadow: 0 4px 12px rgba(0,0,0,.15); animation: slideIn .3s ease; }
        @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        .step-active { background: #dc2626; color: white; }
        .step-done  { background: #10b981; color: white; }
        .step-line-active { background: #dc2626; }
        .product-card-select:hover { border-color: #dc2626; }
        .product-card-select.selected { border-color: #dc2626; background: #fef2f2; }
        .dark .product-card-select.selected { background: #2d1b1b; }
    </style>
</head>
<body class="bg-gray-50 dark:bg-gray-900">
<div id="toastContainer" class="toast-container"></div>

<nav class="sticky top-0 z-50 bg-white dark:bg-gray-800 shadow-lg border-b-4 border-red-600">
    <div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between">
        <a href="../../index.php" class="flex items-center gap-2">
            <div class="bg-red-600 text-white p-2 rounded-lg font-bold"><i class="fas fa-motorcycle"></i></div>
            <span class="font-bold text-black dark:text-white hidden sm:block">Manson Chua</span>
        </a>
        <div class="flex items-center gap-3">
            <a href="dashboard.php" class="text-sm text-gray-600 dark:text-gray-400 hover:text-red-600 font-medium"><i class="fas fa-user mr-1"></i><?php echo htmlspecialchars($userName); ?></a>
            <a href="../public/products.php" class="text-sm text-gray-600 dark:text-gray-400 hover:text-red-600 font-medium"><i class="fas fa-arrow-left mr-1"></i>Products</a>
        </div>
    </div>
</nav>

<!-- Progress Steps -->
<div class="bg-white dark:bg-gray-800 shadow-sm py-4">
    <div class="max-w-3xl mx-auto px-4 flex items-center">
        <div class="flex items-center gap-2 flex-1">
            <div id="step1Badge" class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-sm step-active">1</div>
            <span class="text-sm font-medium text-black dark:text-white">Select Products</span>
        </div>
        <div class="flex-1 h-0.5 bg-gray-200 dark:bg-gray-700 mx-2" id="line1"></div>
        <div class="flex items-center gap-2 flex-1">
            <div id="step2Badge" class="w-8 h-8 rounded-full bg-gray-200 dark:bg-gray-700 flex items-center justify-center font-bold text-sm text-gray-500">2</div>
            <span class="text-sm font-medium text-gray-500 dark:text-gray-400" id="step2Label">Schedule</span>
        </div>
        <div class="flex-1 h-0.5 bg-gray-200 dark:bg-gray-700 mx-2" id="line2"></div>
        <div class="flex items-center gap-2">
            <div id="step3Badge" class="w-8 h-8 rounded-full bg-gray-200 dark:bg-gray-700 flex items-center justify-center font-bold text-sm text-gray-500">3</div>
            <span class="text-sm font-medium text-gray-500 dark:text-gray-400" id="step3Label">Confirm</span>
        </div>
    </div>
</div>

<section class="bg-gradient-to-r from-red-600 to-red-800 text-white py-8 px-4">
    <div class="max-w-7xl mx-auto">
        <h1 class="text-3xl font-bold"><i class="fas fa-calendar-check mr-3"></i>Reserve / Pre-Order</h1>
        <p class="text-red-100 mt-1">Select items and schedule a pickup — subject to admin approval</p>
    </div>
</section>

<main class="max-w-7xl mx-auto px-4 py-8">

    <!-- STEP 1: Product Selection -->
    <div id="step1Content">
        <div class="grid lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2">
                <!-- Search -->
                <div class="mb-4 flex gap-2">
                    <div class="relative flex-1">
                        <i class="fas fa-search absolute left-3 top-2.5 text-gray-400"></i>
                        <input type="text" id="prodSearch" placeholder="Search products..."
                               class="w-full pl-9 pr-4 py-2 border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500 text-sm">
                    </div>
                    <select id="prodCategory" class="px-3 py-2 text-sm border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500">
                        <option value="">All Categories</option>
                        <option>Engines</option><option>Brakes</option><option>Tires</option>
                        <option>Chains</option><option>Electrical</option><option>Body Parts</option>
                        <option>Safety</option><option>Accessories</option>
                    </select>
                </div>

                <!-- Product Grid -->
                <div id="prodLoadingState" class="text-center py-8">
                    <i class="fas fa-spinner fa-spin text-red-600 text-3xl"></i>
                    <p class="text-gray-500 mt-2">Loading products...</p>
                </div>
                <div id="prodGrid" class="grid grid-cols-1 sm:grid-cols-2 gap-3 hidden"></div>
                <div id="prodEmpty" class="hidden text-center py-8 text-gray-400">
                    <i class="fas fa-search text-4xl mb-2"></i>
                    <p>No products found</p>
                </div>

                <!-- Pagination for products -->
                <div id="prodPagination" class="flex justify-center gap-2 mt-4 flex-wrap"></div>
            </div>

            <!-- Selection Summary -->
            <div class="lg:col-span-1">
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-5 sticky top-24">
                    <h3 class="font-bold text-black dark:text-white mb-3 text-lg">
                        <i class="fas fa-list-check text-red-600 mr-1"></i>Selected Items
                        (<span id="selCount">0</span>)
                    </h3>
                    <div id="selList" class="space-y-2 max-h-64 overflow-y-auto mb-4">
                        <p class="text-gray-400 text-sm text-center py-4">No items selected yet</p>
                    </div>
                    <div class="border-t border-gray-200 dark:border-gray-600 pt-3 mb-4">
                        <div class="flex justify-between font-bold text-black dark:text-white">
                            <span>Estimated Total:</span>
                            <span class="text-red-600">₱<span id="selTotal">0.00</span></span>
                        </div>
                    </div>
                    <button onclick="goToStep2()" id="nextBtn1"
                            class="w-full py-3 bg-red-600 hover:bg-red-700 text-white rounded-lg font-bold transition disabled:opacity-50"
                            disabled>
                        Next: Schedule Pickup <i class="fas fa-arrow-right ml-1"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- STEP 2: Schedule -->
    <div id="step2Content" class="hidden max-w-lg mx-auto">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-6">
            <h2 class="text-xl font-bold text-black dark:text-white mb-5">Schedule Your Pickup</h2>
            <div class="mb-4">
                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Preferred Pickup Date <span class="text-red-500">*</span></label>
                <input type="date" id="pickupDate" class="w-full px-4 py-2 border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500"
                       min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                <p class="text-xs text-gray-400 mt-1">Earliest: tomorrow. Pickup is at the store between 8AM - 5PM.</p>
            </div>
            <div class="mb-6">
                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Notes / Special Requests (optional)</label>
                <textarea id="pickupNotes" rows="3" placeholder="Any special instructions..."
                          class="w-full px-4 py-2 text-sm border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500 resize-none"></textarea>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <button onclick="goToStep1()" class="py-3 border-2 border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg font-bold hover:border-red-500 transition">
                    <i class="fas fa-arrow-left mr-1"></i> Back
                </button>
                <button onclick="goToStep3()" class="py-3 bg-red-600 hover:bg-red-700 text-white rounded-lg font-bold transition">
                    Review <i class="fas fa-arrow-right ml-1"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- STEP 3: Confirm -->
    <div id="step3Content" class="hidden max-w-lg mx-auto">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-6">
            <h2 class="text-xl font-bold text-black dark:text-white mb-5">Confirm Your Reservation</h2>

            <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4 mb-4">
                <h3 class="font-bold text-gray-700 dark:text-gray-300 text-sm mb-3">Reservation Details</h3>
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-1"><strong>Customer:</strong> <?php echo htmlspecialchars($userName); ?></p>
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-1"><strong>Pickup Date:</strong> <span id="confirmDate">—</span></p>
                <p class="text-sm text-gray-600 dark:text-gray-400"><strong>Notes:</strong> <span id="confirmNotes">None</span></p>
            </div>

            <div class="mb-4">
                <h3 class="font-bold text-gray-700 dark:text-gray-300 text-sm mb-2">Items</h3>
                <div id="confirmItems" class="space-y-2"></div>
                <div class="border-t border-gray-200 dark:border-gray-600 mt-3 pt-3 flex justify-between font-bold">
                    <span class="text-black dark:text-white">Total:</span>
                    <span class="text-red-600 text-xl">₱<span id="confirmTotal">0.00</span></span>
                </div>
            </div>

            <div class="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-3 text-xs text-blue-700 dark:text-blue-300 mb-5">
                <i class="fas fa-info-circle mr-1"></i>
                Your reservation will be reviewed. You will be contacted within 24 hours for confirmation.
            </div>

            <div class="grid grid-cols-2 gap-3">
                <button onclick="goToStep2()" class="py-3 border-2 border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg font-bold hover:border-red-500 transition">
                    <i class="fas fa-arrow-left mr-1"></i> Back
                </button>
                <button onclick="submitReservation()" id="submitBtn" class="py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-bold transition flex items-center justify-center gap-2">
                    <i class="fas fa-calendar-check"></i> Submit Reservation
                </button>
            </div>
        </div>
    </div>

    <!-- STEP 4: Success -->
    <div id="step4Content" class="hidden max-w-lg mx-auto text-center">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-8">
            <div class="w-20 h-20 bg-green-100 dark:bg-green-900 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-check text-green-600 text-4xl"></i>
            </div>
            <h2 class="text-2xl font-bold text-black dark:text-white mb-2">Reservation Submitted!</h2>
            <p class="text-gray-500 dark:text-gray-400 mb-1">Reservation ID: <span id="successId" class="font-bold text-red-600"></span></p>
            <p class="text-gray-500 dark:text-gray-400 mb-6">We'll review and confirm within 24 hours.</p>
            <div class="grid grid-cols-2 gap-3">
                <a href="../public/products.php" class="py-3 border-2 border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg font-bold hover:border-red-500 transition text-center">
                    Continue Shopping
                </a>
                <a href="dashboard.php" class="py-3 bg-red-600 hover:bg-red-700 text-white rounded-lg font-bold transition text-center">
                    My Dashboard
                </a>
            </div>
        </div>
    </div>
</main>

<footer class="bg-black text-white py-6 px-4 mt-12 text-center text-gray-400 text-sm">
    <p>&copy; 2024 Manson Chua Motor Parts.</p>
</footer>

<script>
const BASE_URL = '';
let selectedItems = {};   // { product_id: { ...product, quantity } }
let currentStep = 1;
let prodPage = 1, prodTotalPages = 1;
let debounceTimer;

function toast(msg, type='success') {
    const c = document.getElementById('toastContainer');
    const d = document.createElement('div');
    const colors = { success:'#10b981', error:'#ef4444', info:'#3b82f6', warning:'#f59e0b' };
    d.className = 'toast'; d.style.background = colors[type]||colors.info; d.textContent = msg;
    c.appendChild(d); setTimeout(() => d.remove(), 3000);
}

// Check if sessionStorage has pre-filled items from product page
function checkPreFilledItems() {
    const stored = sessionStorage.getItem('reserveItems');
    if (stored) {
        const data = JSON.parse(stored);
        if (data.items && data.items.length > 0) {
            data.items.forEach(item => {
                selectedItems[item.product_id] = { id: item.product_id, name: item.name, price: 0, quantity: item.quantity || 1 };
            });
            sessionStorage.removeItem('reserveItems');
        }
    }
}

async function loadProducts(page=1) {
    prodPage = page;
    const search = document.getElementById('prodSearch').value.trim();
    const cat = document.getElementById('prodCategory').value;
    const params = new URLSearchParams({ action: 'list', page, per_page: 12, sort: 'name-asc', include_out_of_stock: '1' });
    if (search) params.set('search', search);
    if (cat) params.set('category', cat);

    document.getElementById('prodLoadingState').classList.remove('hidden');
    document.getElementById('prodGrid').classList.add('hidden');
    document.getElementById('prodEmpty').classList.add('hidden');

    try {
        const r = await fetch(`${BASE_URL}/api/products.php?${params}`);
        const d = await r.json();
        document.getElementById('prodLoadingState').classList.add('hidden');
        if (d.success && d.data.length > 0) {
            prodTotalPages = d.total_pages;
            renderProducts(d.data);
            renderProdPagination();
            document.getElementById('prodGrid').classList.remove('hidden');
        } else {
            document.getElementById('prodEmpty').classList.remove('hidden');
        }
    } catch(e) {
        document.getElementById('prodLoadingState').classList.add('hidden');
        document.getElementById('prodEmpty').classList.remove('hidden');
    }
}

function renderProducts(products) {
    const grid = document.getElementById('prodGrid');
    grid.innerHTML = products.map(p => {
        const isSelected = !!selectedItems[p.id];
        const outOfStock = parseInt(p.stock) === 0;
        const imageSrc = getReservationProductImageSrc(p);
        return `
        <div class="product-card-select border-2 ${isSelected?'border-red-500 selected':'border-gray-200 dark:border-gray-700'} bg-white dark:bg-gray-800 rounded-xl p-3 cursor-pointer transition"
             id="pcard-${p.id}" onclick="${outOfStock ? '' : 'toggleProduct(' + p.id + ',\'' + escH(p.name) + '\',' + p.price + ',' + p.stock + ')'}">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-gradient-to-br from-red-400 to-red-600 rounded-lg flex items-center justify-center flex-shrink-0 overflow-hidden">
                    ${imageSrc
                        ? `<img src="${imageSrc}" alt="${escA(p.name)}" class="w-full h-full object-cover" onerror="this.remove(); this.parentElement.querySelector('.fallback-icon')?.classList.remove('hidden');">`
                        : ''
                    }
                    <i class="fallback-icon fas fa-box text-white text-sm opacity-60 ${imageSrc ? 'hidden' : ''}"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <h4 class="font-bold text-sm text-black dark:text-white truncate">${p.name}</h4>
                    <p class="text-xs text-gray-500">${p.category} · ${p.brand}</p>
                    <p class="text-red-600 font-bold text-sm">₱${parseFloat(p.price).toLocaleString('en-PH',{minimumFractionDigits:2})}</p>
                </div>
                <div class="flex flex-col items-end gap-1">
                    ${outOfStock
                        ? '<span class="text-xs text-gray-400">Out of Stock</span>'
                        : `<span class="text-xs ${parseInt(p.stock)<=10?'text-yellow-600':'text-green-600'} font-semibold">${p.stock} left</span>`
                    }
                    ${isSelected
                        ? `<div class="flex items-center gap-1">
                               <button onclick="event.stopPropagation();chgQty(${p.id},-1)" class="w-5 h-5 bg-gray-200 dark:bg-gray-600 rounded text-xs font-bold">-</button>
                               <span class="w-5 text-center text-xs font-bold text-black dark:text-white">${selectedItems[p.id].quantity}</span>
                               <button onclick="event.stopPropagation();chgQty(${p.id},1,${p.stock})" class="w-5 h-5 bg-gray-200 dark:bg-gray-600 rounded text-xs font-bold">+</button>
                           </div>`
                        : ''
                    }
                    ${!outOfStock ? `<div class="w-5 h-5 rounded border-2 ${isSelected?'bg-red-600 border-red-600':'border-gray-400'} flex items-center justify-center">
                        ${isSelected ? '<i class="fas fa-check text-white text-xs"></i>' : ''}
                    </div>` : ''}
                </div>
            </div>
        </div>`;
    }).join('');
}

function escH(s) { return String(s).replace(/'/g, "\\'"); }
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

function getReservationProductImageSrc(product) {
    return normalizeImagePath(product.image_url);
}

function toggleProduct(id, name, price, stock) {
    if (selectedItems[id]) {
        delete selectedItems[id];
    } else {
        selectedItems[id] = { id, name, price: parseFloat(price), quantity: 1, stock };
    }
    renderProducts(Array.from(document.getElementById('prodGrid').querySelectorAll('[id^="pcard-"]')).map(el => {
        const pid = parseInt(el.id.replace('pcard-',''));
        return selectedItems[pid] ? {...selectedItems[pid], stock: selectedItems[pid].stock } : null;
    }).filter(Boolean));
    // Re-render
    loadProducts(prodPage);
    updateSelectionPanel();
}

function chgQty(id, delta, maxStock) {
    if (!selectedItems[id]) return;
    let newQty = selectedItems[id].quantity + delta;
    if (newQty < 1) { delete selectedItems[id]; }
    else {
        if (maxStock && newQty > maxStock) { toast(`Only ${maxStock} in stock`, 'warning'); return; }
        selectedItems[id].quantity = newQty;
    }
    loadProducts(prodPage);
    updateSelectionPanel();
}

function updateSelectionPanel() {
    const items = Object.values(selectedItems);
    const count = items.length;
    const total = items.reduce((s, i) => s + (i.price * i.quantity), 0);
    document.getElementById('selCount').textContent = count;
    document.getElementById('selTotal').textContent = total.toLocaleString('en-PH', {minimumFractionDigits:2});
    document.getElementById('nextBtn1').disabled = count === 0;

    const listEl = document.getElementById('selList');
    if (count === 0) {
        listEl.innerHTML = '<p class="text-gray-400 text-sm text-center py-4">No items selected yet</p>';
    } else {
        listEl.innerHTML = items.map(item => `
            <div class="flex items-center gap-2 bg-gray-50 dark:bg-gray-700 rounded-lg p-2">
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-bold text-black dark:text-white truncate">${item.name}</p>
                    <p class="text-xs text-gray-500">₱${item.price.toLocaleString('en-PH',{minimumFractionDigits:2})} × ${item.quantity}</p>
                </div>
                <button onclick="chgQty(${item.id},-99)" class="text-red-400 hover:text-red-600 text-xs"><i class="fas fa-times"></i></button>
            </div>`).join('');
    }
}

function renderProdPagination() {
    const c = document.getElementById('prodPagination');
    if (prodTotalPages <= 1) { c.innerHTML=''; return; }
    let html = `<button onclick="loadProducts(${prodPage-1})" ${prodPage===1?'disabled':''} class="px-3 py-1.5 border-2 border-gray-300 dark:border-gray-600 rounded-lg text-sm ${prodPage===1?'opacity-40':''}" ><i class="fas fa-chevron-left"></i></button>`;
    for (let i=1; i<=prodTotalPages; i++) {
        html += `<button onclick="loadProducts(${i})" class="px-3 py-1.5 border-2 ${i===prodPage?'bg-red-600 text-white border-red-600':'border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300'} rounded-lg text-sm">${i}</button>`;
    }
    html += `<button onclick="loadProducts(${prodPage+1})" ${prodPage===prodTotalPages?'disabled':''} class="px-3 py-1.5 border-2 border-gray-300 dark:border-gray-600 rounded-lg text-sm ${prodPage===prodTotalPages?'opacity-40':''}" ><i class="fas fa-chevron-right"></i></button>`;
    c.innerHTML = html;
}

function setStep(n) {
    [1,2,3,4].forEach(s => {
        document.getElementById('step'+s+'Content').classList.add('hidden');
    });
    document.getElementById('step'+n+'Content').classList.remove('hidden');
    currentStep = n;
    [1,2,3].forEach(s => {
        const badge = document.getElementById('step'+s+'Badge');
        if (s < n) { badge.className = 'w-8 h-8 rounded-full flex items-center justify-center font-bold text-sm step-done'; badge.innerHTML = '<i class="fas fa-check text-xs"></i>'; }
        else if (s === n) { badge.className = 'w-8 h-8 rounded-full flex items-center justify-center font-bold text-sm step-active'; badge.textContent = s; }
        else { badge.className = 'w-8 h-8 rounded-full bg-gray-200 dark:bg-gray-700 flex items-center justify-center font-bold text-sm text-gray-500'; badge.textContent = s; }
    });
}

function goToStep1() { setStep(1); }
function goToStep2() {
    if (Object.keys(selectedItems).length === 0) { toast('Select at least one product', 'warning'); return; }
    setStep(2);
}
function goToStep3() {
    const date = document.getElementById('pickupDate').value;
    if (!date) { toast('Please select a pickup date', 'warning'); return; }
    // Populate confirm screen
    document.getElementById('confirmDate').textContent = new Date(date).toLocaleDateString('en-PH', {year:'numeric',month:'long',day:'numeric'});
    const notes = document.getElementById('pickupNotes').value;
    document.getElementById('confirmNotes').textContent = notes || 'None';
    const items = Object.values(selectedItems);
    const total = items.reduce((s,i) => s + i.price * i.quantity, 0);
    document.getElementById('confirmTotal').textContent = total.toLocaleString('en-PH', {minimumFractionDigits:2});
    document.getElementById('confirmItems').innerHTML = items.map(i => `
        <div class="flex justify-between text-sm">
            <span class="text-gray-700 dark:text-gray-300">${i.name} × ${i.quantity}</span>
            <span class="font-bold text-black dark:text-white">₱${(i.price * i.quantity).toLocaleString('en-PH',{minimumFractionDigits:2})}</span>
        </div>`).join('');
    setStep(3);
}

async function submitReservation() {
    const items = Object.values(selectedItems).map(i => ({ product_id: i.id, quantity: i.quantity }));
    if (items.length === 0) { toast('No items selected', 'error'); return; }

    const btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';

    try {
        const r = await fetch(`${BASE_URL}/api/reservations.php?action=create`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                items,
                pickup_date: document.getElementById('pickupDate').value,
                notes: document.getElementById('pickupNotes').value
            })
        });
        const d = await r.json();
        if (d.success) {
            document.getElementById('successId').textContent = '#' + String(d.reservation_id).padStart(5, '0');
            setStep(4);
        } else {
            toast(d.message, 'error');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-calendar-check"></i> Submit Reservation';
        }
    } catch(e) {
        toast('Error submitting reservation', 'error');
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-calendar-check"></i> Submit Reservation';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    checkPreFilledItems();
    updateSelectionPanel();
    loadProducts();
    let dt;
    document.getElementById('prodSearch').addEventListener('input', () => { clearTimeout(dt); dt = setTimeout(() => loadProducts(1), 400); });
    document.getElementById('prodCategory').addEventListener('change', () => loadProducts(1));
});
</script>
</body>
</html>
