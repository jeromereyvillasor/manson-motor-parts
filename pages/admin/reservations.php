<?php
ob_start();
require_once '../../config/db.php';
if (!checkSession() || !in_array($_SESSION['user_type'], ['admin', 'manager'])) {
    ob_end_clean();
    redirectToAdminLogin();
}

$dashboardLink = $_SESSION['user_type'] === 'manager' ? '../manager/dashboard.php' : 'dashboard.php';
$accent = $_SESSION['user_type'] === 'manager' ? 'orange' : 'red';

// Count by status
$counts = ['all'=>0,'pending'=>0,'approved'=>0,'rejected'=>0,'completed'=>0,'cancelled'=>0];
$cntStmt = $pdo->query('SELECT status, COUNT(*) as cnt FROM reservations GROUP BY status');
while ($row = $cntStmt->fetch(PDO::FETCH_ASSOC)) { $counts[$row['status']] = (int)$row['cnt']; $counts['all'] += (int)$row['cnt']; }
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservations - Manson Chua Motor Parts</title>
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

<nav class="fixed top-0 left-0 right-0 z-50 bg-white dark:bg-gray-800 shadow-lg border-b-4 border-<?php echo $accent; ?>-600 h-16 flex items-center px-4">
    <div class="w-full flex justify-between items-center">
        <div class="flex items-center gap-3">
            <button id="sidebarToggle" class="md:hidden p-2"><i class="fas fa-bars text-2xl text-gray-700 dark:text-white"></i></button>
            <div class="flex items-center gap-2">
                <div class="bg-<?php echo $accent; ?>-600 text-white p-2 rounded-lg font-bold"><i class="fas fa-calendar"></i></div>
                <span class="font-bold text-black dark:text-white hidden sm:block">Reservation Management</span>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button onclick="adminLogout()" class="text-gray-600 dark:text-gray-400 hover:text-red-600 text-sm font-medium"><i class="fas fa-sign-out-alt"></i></button>
        </div>
    </div>
</nav>

<?php require_once __DIR__ . '/../../includes/admin-sidebar.php'; ?>

<main class="admin-main-content px-4 md:px-6">
    <!-- Status Tabs -->
    <div class="flex gap-2 mb-6 flex-wrap">
        <?php
        $tabs = [
            ['all',       'All',       ''],
            ['pending',   'Pending',   'yellow'],
            ['approved',  'Approved',  'blue'],
            ['completed', 'Completed', 'green'],
            ['rejected',  'Rejected',  'red'],
            ['cancelled', 'Cancelled', 'gray'],
        ];
        foreach ($tabs as [$key, $label, $color]):
        ?>
        <button onclick="setStatusFilter('<?php echo $key; ?>')" id="tab-<?php echo $key; ?>"
                class="tab-btn px-4 py-2 rounded-lg text-sm font-bold transition border-2 border-transparent">
            <?php echo $label; ?> <span class="ml-1 text-xs">(<?php echo $counts[$key] ?? 0; ?>)</span>
        </button>
        <?php endforeach; ?>
    </div>

    <!-- Search -->
    <div class="mb-4 flex gap-3">
        <div class="relative flex-1">
            <i class="fas fa-search absolute left-3 top-2.5 text-gray-400 text-sm"></i>
            <input type="text" id="searchRes" placeholder="Search by customer name or email..."
                   class="w-full pl-9 pr-4 py-2 text-sm border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500">
        </div>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow overflow-hidden">
        <div id="resLoading" class="text-center py-10"><i class="fas fa-spinner fa-spin text-red-600 text-3xl"></i><p class="text-gray-500 mt-2">Loading...</p></div>
        <div id="resTable" class="hidden overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Res. #</th>
                        <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Customer</th>
                        <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Items</th>
                        <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Pickup</th>
                        <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Total</th>
                        <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Status</th>
                        <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Date</th>
                        <th class="text-center p-3 text-gray-600 dark:text-gray-400 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody id="resBody" class="divide-y divide-gray-100 dark:divide-gray-700"></tbody>
            </table>
        </div>
        <div id="resEmpty" class="hidden text-center py-10">
            <i class="fas fa-calendar-xmark text-gray-200 text-4xl mb-2"></i>
            <p class="text-gray-400">No reservations found</p>
        </div>
        <div id="resPagination" class="p-4 flex justify-between items-center border-t border-gray-100 dark:border-gray-700 flex-wrap gap-2 hidden">
            <p id="resPageInfo" class="text-xs text-gray-500"></p>
            <div id="resPageBtns" class="flex gap-1.5 flex-wrap"></div>
        </div>
    </div>
</main>

<!-- Detail / Action Modal -->
<div id="resModal" class="hidden fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
        <div class="p-6">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold text-black dark:text-white">Reservation <span id="modalResId"></span></h2>
                <button onclick="closeResModal()" class="text-gray-400 hover:text-red-600 text-xl"><i class="fas fa-times"></i></button>
            </div>
            <div id="modalBody"></div>
        </div>
    </div>
</div>

<script src="../../js/main.js"></script>
<script>
const BASE_URL = '';
let currentStatus = 'all';
let currentPage = 1;
let searchTimer;

const statusColors = {
    pending:   'bg-yellow-100 text-yellow-700 dark:bg-yellow-900 dark:text-yellow-300',
    approved:  'bg-blue-100 text-blue-700 dark:bg-blue-900 dark:text-blue-300',
    rejected:  'bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300',
    completed: 'bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-300',
    cancelled: 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300',
};

function toast(msg, type='success') {
    const c = document.getElementById('toastContainer');
    const d = document.createElement('div');
    const colors = {success:'#10b981',error:'#ef4444',info:'#3b82f6',warning:'#f59e0b'};
    d.className='toast'; d.style.background=colors[type]||colors.info; d.textContent=msg;
    c.appendChild(d); setTimeout(()=>d.remove(),3000);
}

function setStatusFilter(status) {
    currentStatus = status;
    currentPage = 1;
    // Update tab styles
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.className = 'tab-btn px-4 py-2 rounded-lg text-sm font-bold transition border-2 border-transparent bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300';
    });
    const activeBtn = document.getElementById('tab-' + status);
    if (activeBtn) activeBtn.className = 'tab-btn px-4 py-2 rounded-lg text-sm font-bold transition border-2 border-red-600 bg-red-600 text-white';
    loadReservations();
}

async function loadReservations(page=1) {
    currentPage = page;
    const status = currentStatus === 'all' ? '' : currentStatus;
    const params = new URLSearchParams({ action: 'all', page, per_page: 15 });
    if (status) params.set('status', status);

    document.getElementById('resLoading').classList.remove('hidden');
    document.getElementById('resTable').classList.add('hidden');
    document.getElementById('resEmpty').classList.add('hidden');
    document.getElementById('resPagination').classList.add('hidden');

    try {
        const r = await fetch(`${BASE_URL}/api/reservations.php?${params}`);
        const d = await r.json();
        document.getElementById('resLoading').classList.add('hidden');

        if (d.success && d.data.length > 0) {
            renderReservations(d.data);
            document.getElementById('resTable').classList.remove('hidden');
            if (d.total_pages > 1) {
                renderPagination(d.page ?? page, d.total_pages, d.total);
                document.getElementById('resPagination').classList.remove('hidden');
            }
        } else {
            document.getElementById('resEmpty').classList.remove('hidden');
        }
    } catch(e) {
        document.getElementById('resLoading').classList.add('hidden');
        document.getElementById('resEmpty').classList.remove('hidden');
        console.error(e);
    }
}

function renderReservations(items) {
    document.getElementById('resBody').innerHTML = items.map(r => `
        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition">
            <td class="p-3 font-bold text-black dark:text-white">#${String(r.id).padStart(5,'0')}</td>
            <td class="p-3">
                <p class="font-semibold text-black dark:text-white text-sm">${r.first_name} ${r.last_name}</p>
                <p class="text-xs text-gray-400">${r.email}</p>
            </td>
            <td class="p-3 text-gray-600 dark:text-gray-400 text-sm">${r.item_count} item(s)</td>
            <td class="p-3 text-gray-600 dark:text-gray-400 text-sm">${r.pickup_date ? new Date(r.pickup_date).toLocaleDateString('en-PH',{month:'short',day:'numeric',year:'numeric'}) : '—'}</td>
            <td class="p-3 font-bold text-red-600">₱${parseFloat(r.total_amount).toLocaleString('en-PH',{minimumFractionDigits:2})}</td>
            <td class="p-3">
                <span class="px-2 py-1 rounded-full text-xs font-bold ${statusColors[r.status] || ''} capitalize">${r.status}</span>
            </td>
            <td class="p-3 text-gray-500 dark:text-gray-400 text-xs">${new Date(r.created_at).toLocaleDateString('en-PH')}</td>
            <td class="p-3 text-center">
                <button onclick="viewReservation(${r.id},'${r.status}')" class="px-3 py-1.5 bg-gray-600 hover:bg-gray-700 text-white rounded-lg text-xs font-bold transition"><i class="fas fa-eye"></i></button>
            </td>
        </tr>`).join('');
}

async function viewReservation(id, status) {
    try {
        const r = await fetch(`${BASE_URL}/api/reservations.php?action=single&id=${id}`);
        const d = await r.json();
        if (!d.success) { toast('Failed to load reservation', 'error'); return; }
        const res = d.data;
        document.getElementById('modalResId').textContent = '#' + String(res.id).padStart(5,'0');

        const actionBtns = {
            pending: `
                <button onclick="updateStatus(${res.id},'approved')" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-bold transition"><i class="fas fa-check mr-1"></i>Approve</button>
                <button onclick="updateStatus(${res.id},'rejected')" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-bold transition"><i class="fas fa-times mr-1"></i>Reject</button>`,
            approved: `<button onclick="updateStatus(${res.id},'completed')" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-bold transition"><i class="fas fa-flag-checkered mr-1"></i>Mark Completed</button>`,
        };

        document.getElementById('modalBody').innerHTML = `
            <div class="grid grid-cols-2 gap-3 mb-4 text-sm">
                <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-3"><p class="text-xs text-gray-500">Customer</p><p class="font-bold text-black dark:text-white">${res.first_name} ${res.last_name}</p></div>
                <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-3"><p class="text-xs text-gray-500">Phone</p><p class="font-bold text-black dark:text-white">${res.phone || '—'}</p></div>
                <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-3"><p class="text-xs text-gray-500">Pickup Date</p><p class="font-bold text-black dark:text-white">${res.pickup_date ? new Date(res.pickup_date).toLocaleDateString('en-PH',{year:'numeric',month:'long',day:'numeric'}) : '—'}</p></div>
                <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-3"><p class="text-xs text-gray-500">Status</p><span class="px-2 py-1 rounded-full text-xs font-bold ${statusColors[res.status]||''} capitalize">${res.status}</span></div>
            </div>
            ${res.notes ? `<p class="text-sm text-gray-600 dark:text-gray-400 mb-3"><strong>Customer Note:</strong> ${res.notes}</p>` : ''}
            <h3 class="font-bold text-black dark:text-white text-sm mb-2">Items</h3>
            <div class="space-y-2 mb-4">
                ${res.items.map(i => `
                <div class="flex justify-between items-center p-2 bg-gray-50 dark:bg-gray-700 rounded-lg text-sm">
                    <div>
                        <p class="font-semibold text-black dark:text-white">${i.product_name}</p>
                        <p class="text-xs text-gray-500">${i.category} · Qty: ${i.quantity}</p>
                    </div>
                    <p class="font-bold text-red-600">₱${parseFloat(i.subtotal).toLocaleString('en-PH',{minimumFractionDigits:2})}</p>
                </div>`).join('')}
            </div>
            <div class="flex justify-between font-bold text-black dark:text-white border-t border-gray-200 dark:border-gray-600 pt-3 mb-4">
                <span>Total</span><span class="text-red-600 text-xl">₱${parseFloat(res.total_amount).toLocaleString('en-PH',{minimumFractionDigits:2})}</span>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Admin Notes</label>
                <textarea id="adminNoteInput" rows="2" class="w-full px-3 py-2 text-sm border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500 resize-none" placeholder="Add note...">${res.admin_notes || ''}</textarea>
            </div>
            ${actionBtns[res.status] ? `<div class="flex gap-2">${actionBtns[res.status]}</div>` : ''}
        `;
        document.getElementById('resModal').classList.remove('hidden');
    } catch(e) { toast('Error loading reservation', 'error'); }
}

async function updateStatus(id, status) {
    const adminNotes = document.getElementById('adminNoteInput')?.value || '';
    try {
        const r = await fetch(`${BASE_URL}/api/reservations.php?action=update-status`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id, status, admin_notes: adminNotes })
        });
        const d = await r.json();
        if (d.success) {
            closeResModal();
            toast(d.message, 'success');
            loadReservations(currentPage);
        } else {
            toast(d.message, 'error');
        }
    } catch(e) { toast('Error updating status', 'error'); }
}

function closeResModal() { document.getElementById('resModal').classList.add('hidden'); }

function renderPagination(page, totalPages, total) {
    document.getElementById('resPageInfo').textContent = `Page ${page} of ${totalPages} (${total} total)`;
    const btns = document.getElementById('resPageBtns');
    let html = `<button onclick="loadReservations(${page-1})" ${page===1?'disabled':''} class="px-3 py-1.5 border border-gray-300 dark:border-gray-600 rounded text-xs ${page===1?'opacity-40':''}"><i class="fas fa-chevron-left"></i></button>`;
    for (let i=Math.max(1,page-2); i<=Math.min(totalPages,page+2); i++) html += `<button onclick="loadReservations(${i})" class="px-3 py-1.5 border ${i===page?'bg-red-600 text-white border-red-600':'border-gray-300 dark:border-gray-600'} rounded text-xs">${i}</button>`;
    html += `<button onclick="loadReservations(${page+1})" ${page===totalPages?'disabled':''} class="px-3 py-1.5 border border-gray-300 dark:border-gray-600 rounded text-xs ${page===totalPages?'opacity-40':''}"><i class="fas fa-chevron-right"></i></button>`;
    btns.innerHTML = html;
}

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

document.getElementById('resModal').addEventListener('click', e => { if (e.target === e.currentTarget) closeResModal(); });

async function adminLogout() {
    await fetch(`${BASE_URL}/api/auth.php?action=logout`, { method: 'POST' });
    window.location.href = '/pages/public/admin-login.php';
}

document.addEventListener('DOMContentLoaded', () => {
    setStatusFilter('all');
});
</script>
</body>
</html>
