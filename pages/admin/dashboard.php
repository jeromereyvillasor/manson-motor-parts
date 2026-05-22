<?php
ob_start();
require_once '../../config/db.php';

// Check if valid session and proper referrer (not direct access)
$hasValidSession = checkSession() && $_SESSION['user_type'] === 'admin';
$hasValidReferrer = isset($_SERVER['HTTP_REFERER']);

// If no valid session OR direct access without referrer, redirect to login
if (!$hasValidSession || !$hasValidReferrer) {
    ob_end_clean();
    header('Location: /pages/public/admin-login.php');
    exit();
}
$liveRefreshSeconds = 45;

// Real stats
$todaySalesStmt  = $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM pos_transactions WHERE DATE(transaction_date)=CURDATE()");
$todaySales      = (float)$todaySalesStmt->fetchColumn();

$monthSalesStmt  = $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM pos_transactions WHERE MONTH(transaction_date)=MONTH(CURDATE()) AND YEAR(transaction_date)=YEAR(CURDATE())");
$monthSales      = (float)$monthSalesStmt->fetchColumn();

$totalOrdersStmt = $pdo->query('SELECT COUNT(*) FROM pos_transactions');
$totalOrders     = (int)$totalOrdersStmt->fetchColumn();

$pendingResStmt  = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status='pending'");
$pendingRes      = (int)$pendingResStmt->fetchColumn();

$customersStmt   = $pdo->query('SELECT COUNT(*) FROM customers');
$totalCustomers  = (int)$customersStmt->fetchColumn();

$_apiUrl2 = 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/api/products.php?action=list&per_page=1&page=1&include_out_of_stock=1';
$_apiResp2 = @file_get_contents($_apiUrl2);
$_apiData2 = $_apiResp2 ? json_decode($_apiResp2, true) : null;
$totalProducts = (isset($_apiData2['total']) && is_numeric($_apiData2['total'])) ? (int)$_apiData2['total'] : (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();

$lowStockStmt    = $pdo->query('SELECT id, name, stock, category FROM products WHERE stock > 0 AND stock <= 10 ORDER BY stock ASC LIMIT 5');
$lowStockItems   = $lowStockStmt->fetchAll(PDO::FETCH_ASSOC);

$outStockStmt    = $pdo->query('SELECT COUNT(*) FROM products WHERE stock = 0');
$outOfStock      = (int)$outStockStmt->fetchColumn();

// Pending reservations detail
$pendingListStmt = $pdo->query("SELECT r.id, r.total_amount, r.pickup_date, c.first_name, c.last_name, COUNT(ri.id) as item_count
    FROM reservations r JOIN customers c ON r.customer_id=c.id
    LEFT JOIN reservation_items ri ON r.id=ri.reservation_id
    WHERE r.status='pending' GROUP BY r.id ORDER BY r.created_at DESC LIMIT 5");
$pendingList     = $pendingListStmt->fetchAll(PDO::FETCH_ASSOC);

// Recent POS transactions
$recentTxnStmt   = $pdo->query('SELECT id, customer_name, total_amount, payment_method, transaction_date FROM pos_transactions ORDER BY transaction_date DESC LIMIT 5');
$recentTxns      = $recentTxnStmt->fetchAll(PDO::FETCH_ASSOC);

// Daily sales last 7 days for chart
$dailyStmt       = $pdo->query("SELECT DATE(transaction_date) as d, COALESCE(SUM(total_amount),0) as t FROM pos_transactions WHERE transaction_date>=DATE_SUB(CURDATE(),INTERVAL 6 DAY) GROUP BY DATE(transaction_date) ORDER BY d ASC");
$dailyRows       = $dailyStmt->fetchAll(PDO::FETCH_ASSOC);
$dailyLabels = $dailyTotals = [];
for ($i=6; $i>=0; $i--) { $day = date('Y-m-d', strtotime("-$i days")); $dailyLabels[] = date('M d', strtotime($day)); $dailyTotals[] = 0; }
foreach ($dailyRows as $row) { $idx = array_search(date('M d', strtotime($row['d'])), $dailyLabels); if ($idx !== false) $dailyTotals[$idx] = round($row['t'], 2); }

// Category dist from products stock value
$catStmt = $pdo->query('SELECT category, COUNT(*) as cnt FROM products GROUP BY category ORDER BY cnt DESC LIMIT 6');
$catRows = $catStmt->fetchAll(PDO::FETCH_ASSOC);
$catLabels = array_column($catRows, 'category');
$catCounts = array_column($catRows, 'cnt');
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Manson Chua Motor Parts</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../../css/main.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-50 dark:bg-gray-900">
    <!-- Navigation -->
    <nav class="fixed top-0 left-0 right-0 z-50 bg-white dark:bg-gray-800 shadow-lg border-b-4 border-red-600 h-16 flex items-center">
        <div class="max-w-full px-4 sm:px-6 lg:px-8 w-full">
            <div class="flex justify-between items-center h-16">
                <button id="sidebarToggle" class="md:hidden p-2 text-gray-700 dark:text-white">
                    <i class="fas fa-bars text-2xl"></i>
                </button>
                <div class="flex items-center gap-2">
                    <div class="bg-red-600 text-white p-2 rounded-lg font-bold">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <h1 class="text-xl font-bold text-black dark:text-white hidden sm:block">Admin Panel</h1>
                </div>
                <div class="flex items-center gap-4">
                    <div class="relative" id="notificationWrap">
                        <button id="notificationBell" class="p-2 relative text-gray-700 dark:text-white" aria-label="Notifications">
                            <i class="fas fa-bell text-2xl"></i>
                            <span id="notifBadge" class="absolute top-0 right-0 bg-red-600 text-white text-xs rounded-full min-w-[20px] h-5 px-1 flex items-center justify-center hidden">0</span>
                        </button>
                        <div id="notificationDropdown" class="hidden absolute right-0 mt-2 w-80 bg-white dark:bg-gray-800 rounded-xl shadow-xl border border-gray-100 dark:border-gray-700 z-50 overflow-hidden">
                            <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100 dark:border-gray-700">
                                <h3 class="font-bold text-sm text-black dark:text-white"><i class="fas fa-bell text-red-600 mr-1"></i>Notifications</h3>
                                <button id="markAllReadBtn" class="text-xs text-red-600 hover:text-red-700 font-semibold">Mark all read</button>
                            </div>
                            <div id="notifList" class="max-h-80 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-700">
                                <p class="px-4 py-4 text-sm text-gray-500">Loading notifications...</p>
                            </div>
                            <div class="px-4 py-2 border-t border-gray-100 dark:border-gray-700 text-right">
                                <a href="reservations.php" class="text-xs text-red-600 hover:text-red-700 font-semibold">Open Reservations →</a>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="flex items-center gap-2 p-2 text-gray-700 dark:text-white">
                            <i class="fas fa-user-circle text-2xl"></i>
                            <span class="hidden md:inline text-sm font-medium text-gray-700 dark:text-gray-200"><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                        </div>
                        <button onclick="logout()" class="ml-1 px-3 py-2 text-sm font-semibold rounded-lg border border-red-200 dark:border-red-900/40 text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-950/30">
                            <i class="fas fa-sign-out-alt mr-1"></i>Logout
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <?php require_once __DIR__ . '/../../includes/admin-sidebar.php'; ?>

    <!-- Main Content -->
    <main class="admin-main-content px-4 md:px-8" style="padding-top:24px">
        <!-- Dashboard Header -->
        <div class="mb-6">
            <div class="mb-3">
                <h1 class="text-3xl font-bold text-black dark:text-white">Dashboard Overview</h1>
                <p class="text-gray-600 dark:text-gray-400"><?php echo date('F Y'); ?> Performance</p>
                <p class="text-xs text-gray-400 mt-1"><i class="fas fa-signal mr-1"></i>Live refresh every <?php echo $liveRefreshSeconds; ?>s</p>
            </div>
            <div class="flex gap-3">
                <a href="sales-report.php" class="px-4 py-2 border-2 border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg text-sm font-medium hover:border-red-500 transition">
                    <i class="fas fa-chart-bar mr-1"></i>Full Report
                </a>
                <a href="../worker/pos.php" class="px-4 py-2 bg-red-600 text-white rounded-lg text-sm font-bold hover:bg-red-700 transition">
                    <i class="fas fa-cash-register mr-1"></i>Open POS
                </a>
            </div>
        </div>

        <!-- Key Metrics -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4 col-span-2">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-red-100 dark:bg-red-900 rounded-lg flex items-center justify-center"><i class="fas fa-peso-sign text-red-600"></i></div>
                    <div><p class="text-xs text-gray-500">Month Revenue</p><p class="text-xl font-bold text-black dark:text-white">₱<?php echo number_format($monthSales, 2); ?></p><p class="text-xs text-gray-400">Today: ₱<?php echo number_format($todaySales, 2); ?></p></div>
                </div>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900 rounded-lg flex items-center justify-center"><i class="fas fa-receipt text-blue-600"></i></div>
                    <div><p class="text-xs text-gray-500">Total Sales</p><p class="text-xl font-bold text-black dark:text-white"><?php echo $totalOrders; ?></p></div>
                </div>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-yellow-100 dark:bg-yellow-900 rounded-lg flex items-center justify-center"><i class="fas fa-clock text-yellow-600"></i></div>
                    <div><p class="text-xs text-gray-500">Pending Res.</p><p class="text-xl font-bold text-black dark:text-white"><?php echo $pendingRes; ?></p></div>
                </div>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-green-100 dark:bg-green-900 rounded-lg flex items-center justify-center"><i class="fas fa-users text-green-600"></i></div>
                    <div><p class="text-xs text-gray-500">Customers</p><p class="text-xl font-bold text-black dark:text-white"><?php echo $totalCustomers; ?></p></div>
                </div>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-purple-100 dark:bg-purple-900 rounded-lg flex items-center justify-center"><i class="fas fa-box text-purple-600"></i></div>
                    <div><p class="text-xs text-gray-500">Products</p><p class="text-xl font-bold text-black dark:text-white"><?php echo $totalProducts; ?></p><p class="text-xs text-red-500"><?php echo $outOfStock; ?> out of stock</p></div>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="grid lg:grid-cols-2 gap-8 mb-8">
            <!-- Sales Chart -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-6">
                <h2 class="text-xl font-bold text-black dark:text-white mb-6 flex items-center gap-2">
                    <i class="fas fa-chart-line text-red-600"></i> Sales Trend (Last 7 Days)
                </h2>
                <div class="chart-container">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>

            <!-- Category Distribution -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-6">
                <h2 class="text-xl font-bold text-black dark:text-white mb-6 flex items-center gap-2">
                    <i class="fas fa-chart-pie text-red-600"></i> Sales by Category
                </h2>
                <div class="chart-container">
                    <canvas id="categoryChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Low Stock Alert -->
        <section class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-5 mb-6">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-lg font-bold text-black dark:text-white flex items-center gap-2">
                    <i class="fas fa-exclamation-triangle text-yellow-500"></i> Low Stock Alert
                </h2>
                <a href="inventory.php" class="text-red-600 hover:text-red-700 font-medium text-sm">Manage Inventory →</a>
            </div>
            <?php if (empty($lowStockItems)): ?>
            <p class="text-center text-gray-400 py-4 text-sm"><i class="fas fa-check-circle text-green-500 mr-1"></i>All products are well-stocked!</p>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Product</th>
                            <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Category</th>
                            <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Stock</th>
                            <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        <?php foreach ($lowStockItems as $item): ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                            <td class="p-3 font-semibold text-black dark:text-white"><?php echo htmlspecialchars($item['name']); ?></td>
                            <td class="p-3 text-gray-500 dark:text-gray-400"><?php echo $item['category']; ?></td>
                            <td class="p-3 font-bold text-yellow-600"><?php echo $item['stock']; ?> left</td>
                            <td class="p-3"><?php if ($item['stock'] <= 3): ?><span class="px-2 py-1 bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-400 rounded-full text-xs font-bold">Critical</span><?php else: ?><span class="px-2 py-1 bg-yellow-100 text-yellow-700 dark:bg-yellow-900 dark:text-yellow-400 rounded-full text-xs font-bold">Low</span><?php endif; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </section>

        <!-- Recent Transactions & Pending Reservations -->
        <div class="grid lg:grid-cols-2 gap-6">
            <!-- Recent POS Transactions -->
            <section class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-5">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-lg font-bold text-black dark:text-white flex items-center gap-2">
                        <i class="fas fa-cash-register text-red-600"></i> Recent POS Sales
                    </h2>
                    <a href="sales-report.php" class="text-red-600 hover:text-red-700 font-medium text-sm">View All →</a>
                </div>
                <?php if (empty($recentTxns)): ?>
                <p class="text-center text-gray-400 py-4 text-sm">No transactions yet. <a href="../worker/pos.php" class="text-red-600 hover:underline">Open POS →</a></p>
                <?php else: ?>
                <div class="space-y-2">
                    <?php foreach ($recentTxns as $txn): ?>
                    <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
                        <div>
                            <p class="font-bold text-black dark:text-white text-sm">#<?php echo str_pad($txn['id'],5,'0',STR_PAD_LEFT); ?> · <?php echo htmlspecialchars($txn['customer_name'] ?? 'Walk-in'); ?></p>
                            <p class="text-xs text-gray-500"><?php echo date('M d, h:i A', strtotime($txn['transaction_date'])); ?> · <?php echo ucfirst($txn['payment_method']); ?></p>
                        </div>
                        <span class="font-bold text-red-600">₱<?php echo number_format($txn['total_amount'],2); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </section>

            <!-- Pending Reservations -->
            <section class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-5">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-lg font-bold text-black dark:text-white flex items-center gap-2">
                        <i class="fas fa-clock text-red-600"></i> Pending Approvals
                        <?php if ($pendingRes > 0): ?><span class="bg-red-600 text-white text-xs px-2 py-0.5 rounded-full"><?php echo $pendingRes; ?></span><?php endif; ?>
                    </h2>
                    <a href="reservations.php" class="text-red-600 hover:text-red-700 font-medium text-sm">Manage →</a>
                </div>
                <?php if (empty($pendingList)): ?>
                <p class="text-center text-gray-400 py-4 text-sm"><i class="fas fa-check-circle text-green-500 mr-1"></i>No pending reservations!</p>
                <?php else: ?>
                <div class="space-y-2">
                    <?php foreach ($pendingList as $res): ?>
                    <div class="flex items-center justify-between p-3 bg-yellow-50 dark:bg-yellow-900/20 rounded-lg border border-yellow-200 dark:border-yellow-800">
                        <div>
                            <p class="font-bold text-black dark:text-white text-sm"><?php echo htmlspecialchars($res['first_name'].' '.$res['last_name']); ?></p>
                            <p class="text-xs text-gray-500"><?php echo $res['item_count']; ?> item(s) · ₱<?php echo number_format($res['total_amount'],2); ?><?php echo $res['pickup_date'] ? ' · ' . date('M d', strtotime($res['pickup_date'])) : ''; ?></p>
                        </div>
                        <a href="reservations.php" class="px-3 py-1.5 bg-green-600 hover:bg-green-700 text-white rounded-lg text-xs font-bold transition">Review</a>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <!-- Scripts -->
    <script src="../../js/main.js"></script>
    <script>
        // Sales Chart — real data from DB
        const salesCtx = document.getElementById('salesChart').getContext('2d');
        new Chart(salesCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($dailyLabels); ?>,
                datasets: [{
                    label: 'Sales Revenue (₱)',
                    data: <?php echo json_encode($dailyTotals); ?>,
                    borderColor: '#dc2626',
                    backgroundColor: 'rgba(220,38,38,0.1)',
                    borderWidth: 3, fill: true, tension: 0.4,
                    pointBackgroundColor: '#dc2626', pointBorderColor: '#fff', pointBorderWidth: 2, pointRadius: 6
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
        });

        // Category Distribution — real product counts
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        new Chart(categoryCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($catLabels); ?>,
                datasets: [{ data: <?php echo json_encode($catCounts); ?>, backgroundColor: ['#dc2626','#2563eb','#16a34a','#d97706','#7c3aed','#0891b2'], borderWidth: 2 }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } } }
        });

        const notificationWrap = document.getElementById('notificationWrap');
        const notificationBell = document.getElementById('notificationBell');
        const notificationDropdown = document.getElementById('notificationDropdown');
        const notifBadge = document.getElementById('notifBadge');
        const notifList = document.getElementById('notifList');
        const markAllReadBtn = document.getElementById('markAllReadBtn');

        function escapeHtml(str) {
            return String(str || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function iconForType(type) {
            if (type === 'order') return 'fa-receipt text-blue-600';
            if (type === 'reservation') return 'fa-calendar text-orange-600';
            if (type === 'low_stock') return 'fa-triangle-exclamation text-yellow-600';
            return 'fa-bell text-gray-500';
        }

        function timeAgo(dateString) {
            const now = new Date();
            const then = new Date(dateString.replace(' ', 'T'));
            const diff = Math.max(0, Math.floor((now - then) / 1000));
            if (diff < 60) return 'just now';
            if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
            if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
            return Math.floor(diff / 86400) + 'd ago';
        }

        async function loadNotifications(markAsRead = false) {
            try {
                const response = await fetch('../../api/notifications.php?action=list&limit=12');
                const result = await response.json();
                if (!result.success) return;

                const unreadCount = Number(result.unread_count || 0);
                if (unreadCount > 0) {
                    notifBadge.textContent = unreadCount > 99 ? '99+' : String(unreadCount);
                    notifBadge.classList.remove('hidden');
                } else {
                    notifBadge.classList.add('hidden');
                }

                const notifications = Array.isArray(result.data) ? result.data : [];
                if (!notifications.length) {
                    notifList.innerHTML = '<p class="px-4 py-4 text-sm text-gray-500">No notifications yet.</p>';
                } else {
                    notifList.innerHTML = notifications.map((item) => {
                        const unreadStyle = Number(item.is_read) === 0 ? 'bg-red-50 dark:bg-red-900/10' : '';
                        return `
                            <div class="px-4 py-3 ${unreadStyle}">
                                <div class="flex items-start gap-3">
                                    <i class="fas ${iconForType(item.type)} mt-1"></i>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-black dark:text-white">${escapeHtml(item.title)}</p>
                                        <p class="text-xs text-gray-600 dark:text-gray-300 mt-0.5">${escapeHtml(item.message)}</p>
                                        <p class="text-[11px] text-gray-400 mt-1">${timeAgo(item.created_at)}</p>
                                    </div>
                                </div>
                            </div>
                        `;
                    }).join('');
                }

                if (markAsRead && unreadCount > 0) {
                    await fetch('../../api/notifications.php?action=mark-read', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ all: true })
                    });
                    notifBadge.classList.add('hidden');
                }
            } catch (error) {
                notifList.innerHTML = '<p class="px-4 py-4 text-sm text-red-500">Failed to load notifications.</p>';
            }
        }

        notificationBell.addEventListener('click', (event) => {
            event.stopPropagation();
            const isHidden = notificationDropdown.classList.contains('hidden');
            if (isHidden) {
                notificationDropdown.classList.remove('hidden');
                loadNotifications(true);
            } else {
                notificationDropdown.classList.add('hidden');
            }
        });

        markAllReadBtn.addEventListener('click', async () => {
            await fetch('../../api/notifications.php?action=mark-read', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ all: true })
            });
            notifBadge.classList.add('hidden');
            loadNotifications(false);
        });

        document.addEventListener('click', (event) => {
            if (!notificationWrap.contains(event.target)) {
                notificationDropdown.classList.add('hidden');
            }
        });

        loadNotifications(false);
        setInterval(() => {
            if (!document.hidden) {
                loadNotifications(false);
            }
        }, 15000);

        function logout() {
            if (confirm('Are you sure you want to logout?')) {
                fetch('../../api/auth.php?action=logout', { method: 'POST' }).then(() => window.location.href = '../../index.php');
            }
        }

        const LIVE_REFRESH_MS = <?php echo (int)$liveRefreshSeconds * 1000; ?>;
        setInterval(() => {
            if (!document.hidden) {
                window.location.reload();
            }
        }, LIVE_REFRESH_MS);
    </script>
</body>
</html>
