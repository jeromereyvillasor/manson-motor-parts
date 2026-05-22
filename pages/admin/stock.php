<?php
ob_start();
require_once '../../config/db.php';
if (!checkSession() || !in_array($_SESSION['user_type'], ['admin', 'manager'])) {
    ob_end_clean();
    redirectToAdminLogin();
}

$dashboardLink = $_SESSION['user_type'] === 'manager' ? '../manager/dashboard.php' : 'dashboard.php';
$accent = $_SESSION['user_type'] === 'manager' ? 'orange' : 'red';
$accentHex = $_SESSION['user_type'] === 'manager' ? '#ea580c' : '#dc2626';

// Auto-create inventory_logs if it doesn't exist yet
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS inventory_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        action_type ENUM('stock_in','stock_out','adjustment','sale_deduction','reservation_hold','reservation_release') NOT NULL,
        quantity_change INT NOT NULL,
        previous_qty INT NOT NULL DEFAULT 0,
        new_qty INT NOT NULL DEFAULT 0,
        reference_type VARCHAR(50) NULL,
        reference_id INT NULL,
        notes TEXT NULL,
        created_by INT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_inv_product (product_id),
        INDEX idx_inv_created (created_at)
    )");
} catch (Exception $e) { /* already exists or no permission — ignore */ }

// Summary stats
$totalIn = $totalOut = $todayIn = $todayOut = 0;
try {
    $totalIn  = (int)$pdo->query("SELECT COALESCE(SUM(quantity_change),0) FROM inventory_logs WHERE action_type='stock_in'")->fetchColumn();
    $totalOut = (int)$pdo->query("SELECT COALESCE(ABS(SUM(quantity_change)),0) FROM inventory_logs WHERE action_type IN ('stock_out','sale_deduction')")->fetchColumn();
    $todayIn  = (int)$pdo->query("SELECT COALESCE(SUM(quantity_change),0) FROM inventory_logs WHERE action_type='stock_in' AND DATE(created_at)=CURDATE()")->fetchColumn();
    $todayOut = (int)$pdo->query("SELECT COALESCE(ABS(SUM(quantity_change)),0) FROM inventory_logs WHERE action_type IN ('stock_out','sale_deduction') AND DATE(created_at)=CURDATE()")->fetchColumn();
} catch (Exception $e) { /* table may be empty or not ready */ }

// Product list for dropdown
$products = [];
try {
    $products = $pdo->query("SELECT id, name, stock FROM products WHERE is_active=1 ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Fallback: try without is_active filter
    try { $products = $pdo->query("SELECT id, name, stock FROM products ORDER BY name")->fetchAll(PDO::FETCH_ASSOC); } catch (Exception $e2) {}
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Management - Manson Chua Motor Parts</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../../css/main.css" rel="stylesheet">
    <style>
        .toast-container { position:fixed; bottom:1.5rem; right:1.5rem; z-index:9999; display:flex; flex-direction:column; gap:8px; }
        .toast { padding:12px 20px; border-radius:8px; color:white; font-weight:600; box-shadow:0 4px 12px rgba(0,0,0,.15); animation:slideIn .3s ease; }
        @keyframes slideIn { from{transform:translateX(100%);opacity:0} to{transform:translateX(0);opacity:1} }
        .tab-active   { background:<?php echo $accentHex; ?>; color:#fff; }
        .tab-inactive { background:transparent; color:#6b7280; border:2px solid #e5e7eb; }
        .dark .tab-inactive { color:#9ca3af; border-color:#4b5563; }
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
                <div class="bg-<?php echo $accent; ?>-600 text-white p-2 rounded-lg font-bold"><i class="fas fa-boxes"></i></div>
                <span class="font-bold text-black dark:text-white hidden sm:block">Stock Management</span>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button onclick="openStockModal()" class="px-4 py-2 bg-<?php echo $accent; ?>-600 text-white rounded-lg text-sm font-bold hover:bg-<?php echo $accent; ?>-700 transition"><i class="fas fa-plus mr-1"></i>Add Entry</button>
            <button onclick="adminLogout()" class="text-gray-600 dark:text-gray-400 hover:text-red-600 text-sm font-medium"><i class="fas fa-sign-out-alt"></i></button>
        </div>
    </div>
</nav>

<?php require_once __DIR__ . '/../../includes/admin-sidebar.php'; ?>

<!-- Main -->
<main class="admin-main-content px-4 md:px-6">

    <!-- Stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-green-100 dark:bg-green-900 rounded-lg flex items-center justify-center"><i class="fas fa-arrow-circle-down text-green-600"></i></div>
                <div>
                    <p class="text-xl font-bold text-black dark:text-white"><?php echo number_format($totalIn); ?></p>
                    <p class="text-xs text-gray-500">Total Stock In</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-red-100 dark:bg-red-900 rounded-lg flex items-center justify-center"><i class="fas fa-arrow-circle-up text-red-600"></i></div>
                <div>
                    <p class="text-xl font-bold text-black dark:text-white"><?php echo number_format($totalOut); ?></p>
                    <p class="text-xs text-gray-500">Total Stock Out</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900 rounded-lg flex items-center justify-center"><i class="fas fa-calendar-day text-blue-600"></i></div>
                <div>
                    <p class="text-xl font-bold text-black dark:text-white"><?php echo number_format($todayIn); ?></p>
                    <p class="text-xs text-gray-500">Stock In Today</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-orange-100 dark:bg-orange-900 rounded-lg flex items-center justify-center"><i class="fas fa-calendar-times text-orange-600"></i></div>
                <div>
                    <p class="text-xl font-bold text-black dark:text-white"><?php echo number_format($todayOut); ?></p>
                    <p class="text-xs text-gray-500">Stock Out Today</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters & Tabs -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4 mb-4">
        <div class="flex flex-col sm:flex-row gap-3 mb-3">
            <!-- Tab filter -->
            <div class="flex gap-2">
                <button onclick="setTab('all')"     id="tabAll"     class="px-4 py-2 text-sm font-bold rounded-lg tab-active">All</button>
                <button onclick="setTab('stock_in')"  id="tabIn"    class="px-4 py-2 text-sm font-bold rounded-lg tab-inactive">Stock In</button>
                <button onclick="setTab('stock_out')" id="tabOut"   class="px-4 py-2 text-sm font-bold rounded-lg tab-inactive">Stock Out</button>
            </div>
            <!-- Date filters -->
            <div class="flex gap-2 flex-wrap sm:ml-auto">
                <input type="date" id="filterDate" class="px-3 py-1.5 text-sm border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500">
                <input type="text" id="filterProduct" placeholder="Search product..." class="px-3 py-1.5 text-sm border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500 w-44">
                <button onclick="applyFilters()" class="px-4 py-1.5 bg-red-600 text-white text-sm rounded-lg font-bold hover:bg-red-700 transition"><i class="fas fa-filter mr-1"></i>Filter</button>
                <button onclick="clearFilters()" class="px-4 py-1.5 border-2 border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-300 text-sm rounded-lg font-bold hover:border-red-500 transition">Clear</button>
            </div>
        </div>
    </div>

    <!-- Stock Logs Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow overflow-hidden">
        <div id="tableLoading" class="text-center py-10">
            <i class="fas fa-spinner fa-spin text-red-600 text-3xl"></i>
            <p class="text-gray-500 mt-2">Loading...</p>
        </div>
        <div id="tableWrap" class="hidden overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Date & Time</th>
                        <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Product</th>
                        <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Type</th>
                        <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Qty Change</th>
                        <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Before</th>
                        <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">After</th>
                        <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Done By</th>
                        <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Notes</th>
                        <th class="text-center p-3 text-gray-600 dark:text-gray-400 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody id="logsBody" class="divide-y divide-gray-100 dark:divide-gray-700"></tbody>
            </table>
        </div>
        <div id="tableEmpty" class="hidden text-center py-10">
            <i class="fas fa-inbox text-gray-200 text-4xl mb-2"></i>
            <p class="text-gray-400">No stock records found</p>
        </div>
    </div>

</main>

<!-- Stock Entry Modal -->
<div id="stockModal" class="hidden fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl w-full max-w-md">
        <div class="p-6">
            <div class="flex justify-between items-center mb-5">
                <h2 class="text-xl font-bold text-black dark:text-white"><i class="fas fa-boxes text-red-600 mr-2"></i>Stock Entry</h2>
                <button onclick="closeStockModal()" class="text-gray-400 hover:text-red-600 text-xl"><i class="fas fa-times"></i></button>
            </div>
            <div class="space-y-4">
                <!-- Type toggle -->
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Type *</label>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" onclick="setStockType('stock_in')" id="btnIn"
                            class="py-3 rounded-lg text-sm font-bold border-2 border-green-500 text-green-600 bg-green-50 dark:bg-green-900/30 transition">
                            <i class="fas fa-arrow-circle-down mr-1"></i>Stock In
                        </button>
                        <button type="button" onclick="setStockType('stock_out')" id="btnOut"
                            class="py-3 rounded-lg text-sm font-bold border-2 border-gray-300 dark:border-gray-600 text-gray-500 dark:text-gray-400 transition">
                            <i class="fas fa-arrow-circle-up mr-1"></i>Stock Out
                        </button>
                    </div>
                    <input type="hidden" id="stockType" value="stock_in">
                </div>
                <!-- Product -->
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Product *</label>
                    <select id="stockProduct" onchange="updateCurrentStock()"
                        class="w-full px-3 py-2 border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500 text-sm">
                        <option value="">-- Select Product --</option>
                        <?php foreach ($products as $pr): ?>
                        <option value="<?php echo $pr['id']; ?>" data-stock="<?php echo $pr['stock']; ?>">
                            <?php echo htmlspecialchars($pr['name']); ?> (Stock: <?php echo $pr['stock']; ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Current stock: <span id="currentStockDisplay" class="font-bold text-red-600">—</span></p>
                </div>
                <!-- Quantity -->
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Quantity *</label>
                    <input type="number" id="stockQty" min="1" value="1"
                        class="w-full px-3 py-2 border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500 text-sm">
                </div>
                <!-- Date override (default = now) -->
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Date <span class="font-normal text-gray-400">(default: now)</span></label>
                    <input type="datetime-local" id="stockDate"
                        class="w-full px-3 py-2 border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500 text-sm">
                </div>
                <!-- Notes -->
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Notes <span class="font-normal text-gray-400">(optional)</span></label>
                    <input type="text" id="stockNotes" placeholder="e.g. Supplier delivery, returned item..."
                        class="w-full px-3 py-2 border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3 pt-2">
                    <button type="button" onclick="closeStockModal()" class="py-2.5 border-2 border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg font-bold text-sm">Cancel</button>
                    <button type="button" onclick="saveEntry()" id="saveBtn" class="py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-lg font-bold text-sm transition">Save</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Log Modal -->
<div id="editModal" class="hidden fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl w-full max-w-md">
        <div class="p-6">
            <div class="flex justify-between items-center mb-5">
                <h2 class="text-xl font-bold text-black dark:text-white"><i class="fas fa-edit text-blue-600 mr-2"></i>Edit Stock Record</h2>
                <button onclick="closeEditModal()" class="text-gray-400 hover:text-red-600 text-xl"><i class="fas fa-times"></i></button>
            </div>
            <input type="hidden" id="editLogId">
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Type *</label>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" onclick="setEditType('stock_in')" id="editBtnIn"
                            class="py-2.5 rounded-lg text-sm font-bold border-2 border-green-500 text-green-600 bg-green-50 dark:bg-green-900/30 transition">
                            <i class="fas fa-arrow-circle-down mr-1"></i>Stock In
                        </button>
                        <button type="button" onclick="setEditType('stock_out')" id="editBtnOut"
                            class="py-2.5 rounded-lg text-sm font-bold border-2 border-gray-300 dark:border-gray-600 text-gray-500 dark:text-gray-400 transition">
                            <i class="fas fa-arrow-circle-up mr-1"></i>Stock Out
                        </button>
                    </div>
                    <input type="hidden" id="editType" value="stock_in">
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Product</label>
                    <p id="editProductName" class="px-3 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg text-sm"></p>
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Quantity *</label>
                    <input type="number" id="editQty" min="1" value="1"
                        class="w-full px-3 py-2 border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Date</label>
                    <input type="datetime-local" id="editDate"
                        class="w-full px-3 py-2 border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Notes</label>
                    <input type="text" id="editNotes" placeholder="Optional notes..."
                        class="w-full px-3 py-2 border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3 pt-2">
                    <button type="button" onclick="closeEditModal()" class="py-2.5 border-2 border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg font-bold text-sm">Cancel</button>
                    <button type="button" onclick="saveEdit()" id="editSaveBtn" class="py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-bold text-sm transition">Save Changes</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirm Modal -->
<div id="deleteModal" class="hidden fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl w-full max-w-sm p-6 text-center">
        <div class="w-14 h-14 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center mx-auto mb-4">
            <i class="fas fa-trash text-red-600 text-2xl"></i>
        </div>
        <h2 class="text-lg font-bold text-black dark:text-white mb-2">Delete this record?</h2>
        <p class="text-gray-500 dark:text-gray-400 text-sm mb-5">This will remove the log entry. <strong>Note:</strong> The actual product stock count will not be reversed automatically.</p>
        <input type="hidden" id="deleteLogId">
        <div class="grid grid-cols-2 gap-3">
            <button onclick="closeDeleteModal()" class="py-2.5 border-2 border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg font-bold text-sm">Cancel</button>
            <button onclick="confirmDelete()" id="deleteSaveBtn" class="py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-lg font-bold text-sm transition">Delete</button>
        </div>
    </div>
</div>

<script src="../../js/main.js"></script>
<script>
const BASE_URL = '';
let allLogs = [];
let activeTab = 'all';

function toast(msg, type='success') {
    const c = document.getElementById('toastContainer');
    const d = document.createElement('div');
    const colors = {success:'#10b981',error:'#ef4444',info:'#3b82f6',warning:'#f59e0b'};
    d.className='toast'; d.style.background=colors[type]||colors.info; d.textContent=msg;
    c.appendChild(d); setTimeout(()=>d.remove(),3500);
}

// ── Load logs ─────────────────────────────────────────────────
async function loadLogs() {
    document.getElementById('tableLoading').classList.remove('hidden');
    document.getElementById('tableWrap').classList.add('hidden');
    document.getElementById('tableEmpty').classList.add('hidden');
    try {
        const r = await fetch(`${BASE_URL}/api/stock.php?action=logs`);
        const d = await r.json();
        allLogs = d.success ? d.data.logs : [];
        applyFilters();
    } catch(e) {
        document.getElementById('tableLoading').classList.add('hidden');
        document.getElementById('tableEmpty').classList.remove('hidden');
    }
}

function applyFilters() {
    const date    = document.getElementById('filterDate').value;
    const search  = document.getElementById('filterProduct').value.trim().toLowerCase();

    let logs = [...allLogs];

    if (activeTab === 'stock_in') {
        logs = logs.filter(l => l.action_type === 'stock_in');
    } else if (activeTab === 'stock_out') {
        logs = logs.filter(l => ['stock_out','sale_deduction'].includes(l.action_type));
    }

    if (date)   logs = logs.filter(l => l.created_at.startsWith(date));
    if (search) logs = logs.filter(l => (l.product_name||'').toLowerCase().includes(search));

    document.getElementById('tableLoading').classList.add('hidden');

    if (logs.length === 0) {
        document.getElementById('tableEmpty').classList.remove('hidden');
        document.getElementById('tableWrap').classList.add('hidden');
        return;
    }

    document.getElementById('tableEmpty').classList.add('hidden');
    document.getElementById('tableWrap').classList.remove('hidden');
    document.getElementById('logsBody').innerHTML = logs.map(l => {
        const change = parseInt(l.quantity_change);
        const isIn = change >= 0;
        const dateStr = new Date(l.created_at).toLocaleString('en-PH', {
            year:'numeric', month:'short', day:'numeric',
            hour:'2-digit', minute:'2-digit'
        });
        return `<tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition">
            <td class="p-3 text-xs text-gray-500 whitespace-nowrap">
                <i class="fas fa-clock text-gray-400 mr-1"></i>${dateStr}
            </td>
            <td class="p-3 font-semibold text-black dark:text-white text-sm">${l.product_name || '—'}</td>
            <td class="p-3">${typeBadge(l.action_type)}</td>
            <td class="p-3 font-bold text-sm ${isIn ? 'text-green-600' : 'text-red-600'}">
                ${isIn ? '+' : ''}${change}
            </td>
            <td class="p-3 text-sm text-gray-500 dark:text-gray-400">${l.previous_qty}</td>
            <td class="p-3 text-sm font-bold text-black dark:text-white">${l.new_qty}</td>
            <td class="p-3 text-xs text-gray-500">${l.actor_name || '—'}</td>
            <td class="p-3 text-xs text-gray-400 max-w-[160px] truncate" title="${l.notes||''}">${l.notes || '—'}</td>
            <td class="p-3">
                <div class="flex items-center justify-center gap-1">
                    <button onclick="openEditModal(${JSON.stringify(l).replace(/"/g,'&quot;')})" title="Edit"
                        class="px-2 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold transition"><i class="fas fa-edit"></i></button>
                    <button onclick="openDeleteModal(${l.id})" title="Delete"
                        class="px-2 py-1.5 bg-red-600 hover:bg-red-700 text-white rounded-lg text-xs font-bold transition"><i class="fas fa-trash"></i></button>
                </div>
            </td>
        </tr>`;
    }).join('');
}

function clearFilters() {
    document.getElementById('filterDate').value = '';
    document.getElementById('filterProduct').value = '';
    applyFilters();
}

// ── Tabs ──────────────────────────────────────────────────────
function setTab(tab) {
    activeTab = tab;
    ['all','stock_in','stock_out'].forEach(t => {
        const id = t === 'all' ? 'tabAll' : t === 'stock_in' ? 'tabIn' : 'tabOut';
        document.getElementById(id).className = `px-4 py-2 text-sm font-bold rounded-lg ${t === tab ? 'tab-active' : 'tab-inactive'}`;
    });
    applyFilters();
}

// ── Stock Modal ───────────────────────────────────────────────
function openStockModal() {
    document.getElementById('stockProduct').value = '';
    document.getElementById('stockQty').value = 1;
    document.getElementById('stockNotes').value = '';
    document.getElementById('currentStockDisplay').textContent = '—';
    // Set default date to now (local)
    const now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
    document.getElementById('stockDate').value = now.toISOString().slice(0,16);
    setStockType('stock_in');
    document.getElementById('stockModal').classList.remove('hidden');
}

function closeStockModal() { document.getElementById('stockModal').classList.add('hidden'); }

function setStockType(type) {
    document.getElementById('stockType').value = type;
    const inBtn  = document.getElementById('btnIn');
    const outBtn = document.getElementById('btnOut');
    if (type === 'stock_in') {
        inBtn.className  = 'py-3 rounded-lg text-sm font-bold border-2 border-green-500 text-green-600 bg-green-50 dark:bg-green-900/30 transition';
        outBtn.className = 'py-3 rounded-lg text-sm font-bold border-2 border-gray-300 dark:border-gray-600 text-gray-500 dark:text-gray-400 transition';
    } else {
        outBtn.className = 'py-3 rounded-lg text-sm font-bold border-2 border-red-500 text-red-600 bg-red-50 dark:bg-red-900/30 transition';
        inBtn.className  = 'py-3 rounded-lg text-sm font-bold border-2 border-gray-300 dark:border-gray-600 text-gray-500 dark:text-gray-400 transition';
    }
}

function updateCurrentStock() {
    const sel = document.getElementById('stockProduct');
    const opt = sel.options[sel.selectedIndex];
    const s = opt ? opt.getAttribute('data-stock') : null;
    document.getElementById('currentStockDisplay').textContent = s !== null && s !== '' ? s : '—';
}

async function saveEntry() {
    const productId = parseInt(document.getElementById('stockProduct').value);
    const type      = document.getElementById('stockType').value;
    const qty       = parseInt(document.getElementById('stockQty').value);
    const notes     = document.getElementById('stockNotes').value.trim();
    const date      = document.getElementById('stockDate').value;

    if (!productId) { toast('Please select a product', 'error'); return; }
    if (!qty || qty < 1) { toast('Enter a valid quantity', 'error'); return; }

    const change = type === 'stock_in' ? qty : -qty;
    const btn = document.getElementById('saveBtn');
    btn.disabled = true; btn.textContent = 'Saving...';

    try {
        const r = await fetch(`${BASE_URL}/api/stock.php?action=adjust`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                product_id:      productId,
                action_type:     type,
                quantity_change: change,
                notes:           notes || null,
                custom_date:     date || null
            })
        });
        const d = await r.json();
        if (d.success) {
            closeStockModal();
            toast(`Stock ${type === 'stock_in' ? 'in' : 'out'} recorded!`, 'success');
            loadLogs();
        } else {
            toast(d.message || 'Failed to save', 'error');
        }
    } catch(e) { toast('Error saving entry', 'error'); }

    btn.disabled = false; btn.textContent = 'Save';
}

// ── Helpers ───────────────────────────────────────────────────
function typeBadge(type) {
    const map = {
        stock_in:            ['bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-400', '<i class="fas fa-arrow-circle-down mr-1"></i>Stock In'],
        stock_out:           ['bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-400', '<i class="fas fa-arrow-circle-up mr-1"></i>Stock Out'],
        sale_deduction:      ['bg-orange-100 text-orange-700 dark:bg-orange-900 dark:text-orange-400', '<i class="fas fa-shopping-cart mr-1"></i>Sale'],
        adjustment:          ['bg-blue-100 text-blue-700 dark:bg-blue-900 dark:text-blue-400', '<i class="fas fa-sliders-h mr-1"></i>Adjustment'],
        reservation_hold:    ['bg-yellow-100 text-yellow-700 dark:bg-yellow-900 dark:text-yellow-400', '<i class="fas fa-pause-circle mr-1"></i>Hold'],
        reservation_release: ['bg-purple-100 text-purple-700 dark:bg-purple-900 dark:text-purple-400', '<i class="fas fa-play-circle mr-1"></i>Released'],
    };
    const [cls, label] = map[type] || ['bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300', type];
    return `<span class="px-2 py-0.5 rounded-full text-xs font-semibold ${cls}">${label}</span>`;
}

// ── Edit Modal ────────────────────────────────────────────────
function openEditModal(l) {
    document.getElementById('editLogId').value = l.id;
    document.getElementById('editProductName').textContent = l.product_name || '—';
    document.getElementById('editNotes').value = l.notes || '';

    // Determine type from action_type
    const isIn = ['stock_in'].includes(l.action_type);
    setEditType(isIn ? 'stock_in' : 'stock_out');

    // Quantity (always positive in the field)
    document.getElementById('editQty').value = Math.abs(parseInt(l.quantity_change));

    // Format date for datetime-local input
    const dt = l.created_at ? l.created_at.replace(' ', 'T').slice(0,16) : '';
    document.getElementById('editDate').value = dt;

    document.getElementById('editModal').classList.remove('hidden');
}

function closeEditModal() { document.getElementById('editModal').classList.add('hidden'); }

function setEditType(type) {
    document.getElementById('editType').value = type;
    const inBtn  = document.getElementById('editBtnIn');
    const outBtn = document.getElementById('editBtnOut');
    if (type === 'stock_in') {
        inBtn.className  = 'py-2.5 rounded-lg text-sm font-bold border-2 border-green-500 text-green-600 bg-green-50 dark:bg-green-900/30 transition';
        outBtn.className = 'py-2.5 rounded-lg text-sm font-bold border-2 border-gray-300 dark:border-gray-600 text-gray-500 dark:text-gray-400 transition';
    } else {
        outBtn.className = 'py-2.5 rounded-lg text-sm font-bold border-2 border-red-500 text-red-600 bg-red-50 dark:bg-red-900/30 transition';
        inBtn.className  = 'py-2.5 rounded-lg text-sm font-bold border-2 border-gray-300 dark:border-gray-600 text-gray-500 dark:text-gray-400 transition';
    }
}

async function saveEdit() {
    const id    = parseInt(document.getElementById('editLogId').value);
    const type  = document.getElementById('editType').value;
    const qty   = parseInt(document.getElementById('editQty').value);
    const notes = document.getElementById('editNotes').value.trim();
    const date  = document.getElementById('editDate').value;

    if (!qty || qty < 1) { toast('Enter a valid quantity', 'error'); return; }

    const change = type === 'stock_in' ? qty : -qty;
    const btn = document.getElementById('editSaveBtn');
    btn.disabled = true; btn.textContent = 'Saving...';

    try {
        const r = await fetch(`${BASE_URL}/api/stock.php?action=edit`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id, action_type: type, quantity_change: change, notes: notes || null, custom_date: date || null })
        });
        const d = await r.json();
        if (d.success) {
            closeEditModal();
            toast('Record updated!', 'success');
            loadLogs();
        } else {
            toast(d.message || 'Failed to update', 'error');
        }
    } catch(e) { toast('Error updating record', 'error'); }
    btn.disabled = false; btn.textContent = 'Save Changes';
}

// ── Delete Modal ──────────────────────────────────────────────
function openDeleteModal(id) {
    document.getElementById('deleteLogId').value = id;
    document.getElementById('deleteModal').classList.remove('hidden');
}
function closeDeleteModal() { document.getElementById('deleteModal').classList.add('hidden'); }

async function confirmDelete() {
    const id = parseInt(document.getElementById('deleteLogId').value);
    const btn = document.getElementById('deleteSaveBtn');
    btn.disabled = true; btn.textContent = 'Deleting...';
    try {
        const r = await fetch(`${BASE_URL}/api/stock.php?action=delete`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        const d = await r.json();
        if (d.success) {
            closeDeleteModal();
            toast('Record deleted!', 'success');
            loadLogs();
        } else {
            toast(d.message || 'Failed to delete', 'error');
        }
    } catch(e) { toast('Error deleting record', 'error'); }
    btn.disabled = false; btn.textContent = 'Delete';
}

async function adminLogout() {
    await fetch(`${BASE_URL}/api/auth.php?action=logout`, { method: 'POST' });
    window.location.href = '/pages/public/admin-login.php';
}

document.addEventListener('DOMContentLoaded', loadLogs);
</script>
</body>
</html>
