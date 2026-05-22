<?php
ob_start();
require_once '../../config/db.php';
if (!checkSession() || !in_array($_SESSION['user_type'], ['admin', 'manager'])) {
    ob_end_clean();
    redirectToAdminLogin();
}

$dashboardLink = $_SESSION['user_type'] === 'manager' ? '../manager/dashboard.php' : 'dashboard.php';
$accent = $_SESSION['user_type'] === 'manager' ? 'orange' : 'red';

// Get stats — use API total for product count (only products with images = visible)
$_apiUrl = 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/api/products.php?action=list&per_page=1&page=1&include_out_of_stock=1';
$_apiResp = @file_get_contents($_apiUrl);
$_apiData = $_apiResp ? json_decode($_apiResp, true) : null;
$totalProducts = (isset($_apiData['total']) && is_numeric($_apiData['total'])) ? (int)$_apiData['total'] : (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$lowStmt   = $pdo->query('SELECT COUNT(*) FROM products WHERE stock > 0 AND stock <= 10'); $lowStock = (int)$lowStmt->fetchColumn();
$outStmt   = $pdo->query('SELECT COUNT(*) FROM products WHERE stock = 0'); $outOfStock = (int)$outStmt->fetchColumn();
$valStmt   = $pdo->query('SELECT SUM(price * stock) FROM products'); $inventoryValue = (float)$valStmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory - Manson Chua Motor Parts</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../../css/main.css" rel="stylesheet">
    <style>
        .sidebar { height: calc(100vh - 64px); }
        .toast-container { position:fixed; bottom:1.5rem; right:1.5rem; z-index:9999; display:flex; flex-direction:column; gap:8px; }
        .toast { padding:12px 20px; border-radius:8px; color:white; font-weight:600; box-shadow:0 4px 12px rgba(0,0,0,.15); animation:slideIn .3s ease; }
        @keyframes slideIn { from{transform:translateX(100%);opacity:0} to{transform:translateX(0);opacity:1} }
    </style>
</head>
<body class="bg-gray-50 dark:bg-gray-900">
<div id="toastContainer" class="toast-container"></div>

<!-- Nav -->
<nav class="fixed top-0 left-0 right-0 z-50 bg-white dark:bg-gray-800 shadow-lg border-b-4 border-<?php echo $accent; ?>-600 h-16 flex items-center px-4">
    <div class="w-full flex justify-between items-center">
        <div class="flex items-center gap-3">
            <button id="sidebarToggle" class="md:hidden p-2"><i class="fas fa-bars text-2xl text-gray-700 dark:text-white"></i></button>
            <div class="flex items-center gap-2">
                <div class="bg-<?php echo $accent; ?>-600 text-white p-2 rounded-lg font-bold"><i class="fas fa-box"></i></div>
                <span class="font-bold text-black dark:text-white hidden sm:block">Inventory Management</span>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button onclick="openAddModal()" class="px-4 py-2 bg-<?php echo $accent; ?>-600 text-white rounded-lg text-sm font-bold hover:bg-<?php echo $accent; ?>-700 transition"><i class="fas fa-plus mr-1"></i>Add Product</button>
            <button onclick="adminLogout()" class="text-gray-600 dark:text-gray-400 hover:text-red-600 text-sm font-medium"><i class="fas fa-sign-out-alt"></i></button>
        </div>
    </div>
</nav>

<?php require_once __DIR__ . '/../../includes/admin-sidebar.php'; ?>

<!-- Main -->
<main class="admin-main-content px-4 md:px-6">
    <!-- Stats Row -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900 rounded-lg flex items-center justify-center"><i class="fas fa-box text-blue-600"></i></div>
                <div><p class="text-xl font-bold text-black dark:text-white"><?php echo $totalProducts; ?></p><p class="text-xs text-gray-500">Total Products</p></div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-yellow-100 dark:bg-yellow-900 rounded-lg flex items-center justify-center"><i class="fas fa-exclamation-triangle text-yellow-600"></i></div>
                <div><p class="text-xl font-bold text-black dark:text-white"><?php echo $lowStock; ?></p><p class="text-xs text-gray-500">Low Stock</p></div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-red-100 dark:bg-red-900 rounded-lg flex items-center justify-center"><i class="fas fa-times-circle text-red-600"></i></div>
                <div><p class="text-xl font-bold text-black dark:text-white"><?php echo $outOfStock; ?></p><p class="text-xs text-gray-500">Out of Stock</p></div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-green-100 dark:bg-green-900 rounded-lg flex items-center justify-center"><i class="fas fa-peso-sign text-green-600"></i></div>
                <div><p class="text-lg font-bold text-black dark:text-white">₱<?php echo number_format($inventoryValue, 0); ?></p><p class="text-xs text-gray-500">Inventory Value</p></div>
            </div>
        </div>
    </div>

    <!-- Toolbar -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4 mb-4 flex flex-col sm:flex-row gap-3">
        <div class="relative flex-1">
            <i class="fas fa-search absolute left-3 top-2.5 text-gray-400 text-sm"></i>
            <input type="text" id="searchInput" placeholder="Search products..."
                   class="w-full pl-9 pr-4 py-2 text-sm border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500">
        </div>
        <select id="catFilter" class="px-3 py-2 text-sm border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500">
            <option value="">All Categories</option>
            <option>Engines</option><option>Brakes</option><option>Tires</option><option>Chains</option>
            <option>Electrical</option><option>Body Parts</option><option>Safety</option><option>Accessories</option>
        </select>
        <select id="stockFilter" class="px-3 py-2 text-sm border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500">
            <option value="">All Stock</option>
            <option value="in-stock">In Stock</option>
            <option value="low-stock">Low Stock</option>
            <option value="out-of-stock">Out of Stock</option>
        </select>
    </div>

    <!-- Products Table -->
    <div id="sectionProducts" class="bg-white dark:bg-gray-800 rounded-xl shadow overflow-hidden">
        <div id="tableLoading" class="text-center py-10">
            <i class="fas fa-spinner fa-spin text-red-600 text-3xl"></i>
            <p class="text-gray-500 mt-2">Loading...</p>
        </div>
        <div id="tableWrap" class="hidden overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Product</th>
                        <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Category</th>
                        <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Brand</th>
                        <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Price</th>
                        <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Stock</th>
                        <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Condition</th>
                        <th class="text-center p-3 text-gray-600 dark:text-gray-400 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody id="productsTableBody" class="divide-y divide-gray-100 dark:divide-gray-700"></tbody>
            </table>
        </div>
        <div id="tableEmpty" class="hidden text-center py-10">
            <i class="fas fa-box-open text-gray-200 text-4xl mb-2"></i>
            <p class="text-gray-400">No products found</p>
        </div>
        <div id="tablePagination" class="p-4 flex justify-between items-center border-t border-gray-100 dark:border-gray-700 flex-wrap gap-2">
            <p id="paginationInfo" class="text-xs text-gray-500"></p>
            <div id="paginationBtns" class="flex gap-1.5 flex-wrap"></div>
        </div>
    </div>
</main>

<!-- Add/Edit Product Modal -->
<div id="productModal" class="hidden fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
        <div class="p-6">
            <div class="flex justify-between items-center mb-5">
                <h2 id="modalTitle" class="text-xl font-bold text-black dark:text-white">Add Product</h2>
                <button onclick="closeModal()" class="text-gray-400 hover:text-red-600 text-xl"><i class="fas fa-times"></i></button>
            </div>
            <form id="productForm" class="space-y-4">
                <input type="hidden" id="productId">
                <div class="grid grid-cols-1 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Product Name *</label>
                        <input type="text" id="pName" required class="w-full px-3 py-2 border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Description</label>
                        <textarea id="pDesc" rows="2" class="w-full px-3 py-2 border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500 text-sm resize-none"></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Price (₱) *</label>
                            <input type="number" id="pPrice" step="0.01" min="0" required class="w-full px-3 py-2 border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500 text-sm">
                        </div>
                        <div id="stockFieldWrap">
                            <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Initial Stock *</label>
                            <input type="number" id="pStock" min="0" required class="w-full px-3 py-2 border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500 text-sm">
                        </div>
                        <div id="stockReadonlyWrap" class="hidden">
                            <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Current Stock</label>
                            <p class="px-3 py-2 bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400 rounded-lg text-sm">Manage stock via <a href="stock.php" class="text-red-600 font-bold hover:underline">Stock page</a></p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Category *</label>
                            <select id="pCategory" class="w-full px-3 py-2 border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500 text-sm">
                                <option>Engines</option><option>Brakes</option><option>Tires</option><option>Chains</option>
                                <option>Electrical</option><option>Body Parts</option><option>Safety</option><option>Accessories</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Brand</label>
                            <input type="text" id="pBrand" placeholder="Generic" class="w-full px-3 py-2 border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Condition</label>
                        <select id="pCondition" class="w-full px-3 py-2 border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500 text-sm">
                            <option value="new">New</option>
                            <option value="used">Used</option>
                            <option value="refurbished">Refurbished</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3 pt-2">
                    <button type="button" onclick="closeModal()" class="py-2.5 border-2 border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg font-bold hover:border-red-500 transition text-sm">Cancel</button>
                    <button type="submit" id="saveBtn" class="py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-lg font-bold transition text-sm">Save Product</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation -->
<div id="deleteModal" class="hidden fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl p-6 max-w-sm w-full text-center">
        <div class="w-14 h-14 bg-red-100 dark:bg-red-900 rounded-full flex items-center justify-center mx-auto mb-4">
            <i class="fas fa-trash text-red-600 text-2xl"></i>
        </div>
        <h2 class="text-lg font-bold text-black dark:text-white mb-2">Delete Product?</h2>
        <p class="text-gray-500 dark:text-gray-400 text-sm mb-5">This action cannot be undone. The product will be permanently removed.</p>
        <input type="hidden" id="deleteProductId">
        <div class="grid grid-cols-2 gap-3">
            <button onclick="document.getElementById('deleteModal').classList.add('hidden')" class="py-2.5 border-2 border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg font-bold text-sm">Cancel</button>
            <button onclick="confirmDelete()" class="py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-lg font-bold text-sm transition">Delete</button>
        </div>
    </div>
</div>

<script src="../../js/main.js"></script>
<script>
const BASE_URL = '';
let currentPage = 1;
let debounceTimer;

function toast(msg, type='success') {
    const c = document.getElementById('toastContainer');
    const d = document.createElement('div');
    const colors = {success:'#10b981',error:'#ef4444',info:'#3b82f6',warning:'#f59e0b'};
    d.className='toast'; d.style.background=colors[type]||colors.info; d.textContent=msg;
    c.appendChild(d); setTimeout(()=>d.remove(),3000);
}

async function loadProducts(page=1) {
    currentPage = page;
    const search = document.getElementById('searchInput').value.trim();
    const cat    = document.getElementById('catFilter').value;
    const stock  = document.getElementById('stockFilter').value;
    const params = new URLSearchParams({ action:'list', page, per_page:15, sort:'name-asc', include_out_of_stock:'1' });
    if (search) params.set('search', search);
    if (cat)    params.set('category', cat);
    if (stock)  params.set('stock', stock);

    document.getElementById('tableLoading').classList.remove('hidden');
    document.getElementById('tableWrap').classList.add('hidden');
    document.getElementById('tableEmpty').classList.add('hidden');

    try {
        const r = await fetch(`${BASE_URL}/api/products.php?${params}`);
        const d = await r.json();
        document.getElementById('tableLoading').classList.add('hidden');
        if (d.success && d.data.length > 0) {
            renderTable(d.data);
            renderPagination(d.page, d.total_pages, d.total);
            document.getElementById('tableWrap').classList.remove('hidden');
        } else {
            document.getElementById('tableEmpty').classList.remove('hidden');
        }
    } catch(e) {
        document.getElementById('tableLoading').classList.add('hidden');
        document.getElementById('tableEmpty').classList.remove('hidden');
    }
}

function stockBadge(stock) {
    const s = parseInt(stock);
    if (s > 10) return `<span class="px-2 py-0.5 bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-400 rounded-full text-xs font-semibold">${s}</span>`;
    if (s > 0)  return `<span class="px-2 py-0.5 bg-yellow-100 text-yellow-700 dark:bg-yellow-900 dark:text-yellow-400 rounded-full text-xs font-semibold">${s} ⚠</span>`;
    return `<span class="px-2 py-0.5 bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-400 rounded-full text-xs font-semibold">0 ✗</span>`;
}

function renderTable(products) {
    document.getElementById('productsTableBody').innerHTML = products.map(p => `
        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition" id="row-${p.id}">
            <td class="p-3">
                <p class="font-semibold text-black dark:text-white text-sm">${p.name}</p>
                <p class="text-xs text-gray-400 mt-0.5 truncate max-w-[200px]">${p.description || '—'}</p>
            </td>
            <td class="p-3 text-gray-600 dark:text-gray-400 text-sm">${p.category || '—'}</td>
            <td class="p-3 text-gray-600 dark:text-gray-400 text-sm">${p.brand || 'Generic'}</td>
            <td class="p-3 font-bold text-red-600">₱${parseFloat(p.price).toLocaleString('en-PH',{minimumFractionDigits:2})}</td>
            <td class="p-3">${stockBadge(p.stock)}</td>
            <td class="p-3 text-gray-600 dark:text-gray-400 text-xs capitalize">${p.condition_type || 'new'}</td>
            <td class="p-3">
                <div class="flex items-center justify-center gap-1 flex-wrap">
                    <button onclick="openEditModal(${JSON.stringify(p).replace(/"/g,'&quot;')})" title="Edit"
                        class="px-2 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold transition"><i class="fas fa-edit"></i></button>
                    <button onclick="openDeleteModal(${p.id})" title="Delete"
                        class="px-2 py-1.5 bg-red-600 hover:bg-red-700 text-white rounded-lg text-xs font-bold transition"><i class="fas fa-trash"></i></button>
                </div>
            </td>
        </tr>`).join('');
}

function renderPagination(page, totalPages, total) {
    document.getElementById('paginationInfo').textContent = `Page ${page} of ${totalPages} (${total} products)`;
    const btns = document.getElementById('paginationBtns');
    let html = `<button onclick="loadProducts(${page-1})" ${page===1?'disabled':''} class="px-3 py-1.5 border border-gray-300 dark:border-gray-600 rounded text-xs ${page===1?'opacity-40':'hover:border-red-500'}"><i class="fas fa-chevron-left"></i></button>`;
    const start = Math.max(1, page-2), end = Math.min(totalPages, page+2);
    if (start > 1) html += `<button onclick="loadProducts(1)" class="px-3 py-1.5 border border-gray-300 dark:border-gray-600 rounded text-xs">1</button>`;
    if (start > 2) html += `<span class="px-1 text-gray-400">...</span>`;
    for (let i=start; i<=end; i++) html += `<button onclick="loadProducts(${i})" class="px-3 py-1.5 border ${i===page?'bg-red-600 text-white border-red-600':'border-gray-300 dark:border-gray-600 hover:border-red-500'} rounded text-xs">${i}</button>`;
    if (end < totalPages-1) html += `<span class="px-1 text-gray-400">...</span>`;
    if (end < totalPages) html += `<button onclick="loadProducts(${totalPages})" class="px-3 py-1.5 border border-gray-300 dark:border-gray-600 rounded text-xs">${totalPages}</button>`;
    html += `<button onclick="loadProducts(${page+1})" ${page===totalPages?'disabled':''} class="px-3 py-1.5 border border-gray-300 dark:border-gray-600 rounded text-xs ${page===totalPages?'opacity-40':'hover:border-red-500'}"><i class="fas fa-chevron-right"></i></button>`;
    btns.innerHTML = html;
}

function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Add Product';
    document.getElementById('productId').value = '';
    document.getElementById('productForm').reset();
    document.getElementById('stockFieldWrap').classList.remove('hidden');
    document.getElementById('pStock').setAttribute('required', '');
    document.getElementById('stockReadonlyWrap').classList.add('hidden');
    document.getElementById('productModal').classList.remove('hidden');
}

function openEditModal(product) {
    document.getElementById('modalTitle').textContent = 'Edit Product';
    document.getElementById('productId').value = product.id;
    document.getElementById('pName').value = product.name;
    document.getElementById('pDesc').value = product.description || '';
    document.getElementById('pPrice').value = product.price;
    document.getElementById('pCategory').value = product.category || 'Accessories';
    document.getElementById('pBrand').value = product.brand || '';
    document.getElementById('pCondition').value = product.condition_type || 'new';
    document.getElementById('stockFieldWrap').classList.add('hidden');
    document.getElementById('pStock').removeAttribute('required');
    document.getElementById('stockReadonlyWrap').classList.remove('hidden');
    document.getElementById('productModal').classList.remove('hidden');
}

function closeModal() { document.getElementById('productModal').classList.add('hidden'); }

function openDeleteModal(id) {
    document.getElementById('deleteProductId').value = id;
    document.getElementById('deleteModal').classList.remove('hidden');
}

async function confirmDelete() {
    const id = parseInt(document.getElementById('deleteProductId').value);
    try {
        const r = await fetch(`${BASE_URL}/api/products.php?action=delete`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        const d = await r.json();
        if (d.success) {
            document.getElementById('deleteModal').classList.add('hidden');
            toast('Product deleted', 'success');
            loadProducts(currentPage);
        } else {
            toast(d.message, 'error');
        }
    } catch(e) { toast('Error deleting product', 'error'); }
}

document.getElementById('productForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const id = document.getElementById('productId').value;
    const action = id ? 'update' : 'create';
    const payload = {
        name: document.getElementById('pName').value,
        description: document.getElementById('pDesc').value,
        price: parseFloat(document.getElementById('pPrice').value),
        ...(!id && { stock: parseInt(document.getElementById('pStock').value) }),
        category: document.getElementById('pCategory').value,
        brand: document.getElementById('pBrand').value || 'Generic',
        condition_type: document.getElementById('pCondition').value
    };
    if (id) payload.id = parseInt(id);

    const btn = document.getElementById('saveBtn');
    btn.disabled = true; btn.textContent = 'Saving...';

    try {
        const r = await fetch(`${BASE_URL}/api/products.php?action=${action}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const d = await r.json();
        if (d.success) {
            closeModal();
            toast(d.message, 'success');
            loadProducts(currentPage);
        } else {
            toast(d.message, 'error');
        }
    } catch(e) { toast('Error saving product', 'error'); }

    btn.disabled = false; btn.textContent = 'Save Product';
});

// Sidebar toggle (persistent state)
const sidebar = document.getElementById('sidebar');
const sidebarToggle = document.getElementById('sidebarToggle');

function applySidebarState() {
    if (!sidebar) return;

    if (window.innerWidth >= 768) {
        sidebar.classList.remove('-translate-x-full');
        return;
    }

    sidebar.classList.add('-translate-x-full');
}

sidebarToggle?.addEventListener('click', () => {
    if (!sidebar) return;
    sidebar.classList.toggle('-translate-x-full');
});

window.addEventListener('resize', applySidebarState);
applySidebarState();

// Filters
let dt;
document.getElementById('searchInput').addEventListener('input', () => { clearTimeout(dt); dt = setTimeout(() => loadProducts(1), 400); });
document.getElementById('catFilter').addEventListener('change', () => loadProducts(1));
document.getElementById('stockFilter').addEventListener('change', () => loadProducts(1));

async function adminLogout() {
    await fetch(`${BASE_URL}/api/auth.php?action=logout`, { method: 'POST' });
    window.location.href = '/pages/public/admin-login.php';
}

document.addEventListener('DOMContentLoaded', () => loadProducts());
</script>
</body>
</html>
