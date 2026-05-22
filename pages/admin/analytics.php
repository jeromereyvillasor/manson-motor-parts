<?php
ob_start();
require_once '../../config/db.php';
if (!checkSession() || $_SESSION['user_type'] !== 'admin') {
    ob_end_clean();
    redirectToAdminLogin();
}

// ── KPI Stats ──────────────────────────────────────────────────────────────
$totalRevenue   = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM pos_transactions")->fetchColumn();
$totalTxns      = (int)  $pdo->query("SELECT COUNT(*) FROM pos_transactions")->fetchColumn();
$avgTxnVal      = $totalTxns > 0 ? round($totalRevenue / $totalTxns, 2) : 0;
$totalItemsSold = (int)  $pdo->query("SELECT COALESCE(SUM(quantity),0) FROM pos_transaction_items")->fetchColumn();
$totalCustomers = (int)  $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$totalProducts  = (int)  $pdo->query("SELECT COUNT(*) FROM products WHERE stock > 0")->fetchColumn();

// ── Monthly Revenue — last 6 months ───────────────────────────────────────
$monthlyStmt = $pdo->query(
    "SELECT DATE_FORMAT(transaction_date,'%Y-%m') as period,
            DATE_FORMAT(transaction_date,'%b %Y') as label,
            COALESCE(SUM(total_amount),0) as revenue,
            COUNT(*) as cnt
     FROM pos_transactions
     WHERE transaction_date >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
     GROUP BY period, label ORDER BY period ASC"
);
$monthlyRows = $monthlyStmt->fetchAll(PDO::FETCH_ASSOC);
$monthlyLabels  = array_column($monthlyRows, 'label');
$monthlyRevenue = array_map(fn($r) => round($r['revenue'], 2), $monthlyRows);
$monthlyCounts  = array_map(fn($r) => (int)$r['cnt'], $monthlyRows);

// ── Revenue by Category ────────────────────────────────────────────────────
$catRevStmt = $pdo->query(
    "SELECT p.category, COALESCE(SUM(pti.subtotal),0) as revenue
     FROM pos_transaction_items pti
     JOIN products p ON pti.product_id = p.id
     GROUP BY p.category ORDER BY revenue DESC"
);
$catRevRows = $catRevStmt->fetchAll(PDO::FETCH_ASSOC);

// ── Payment Method Breakdown ───────────────────────────────────────────────
$payStmt = $pdo->query(
    "SELECT payment_method, COUNT(*) as cnt FROM pos_transactions GROUP BY payment_method ORDER BY cnt DESC"
);
$payRows = $payStmt->fetchAll(PDO::FETCH_ASSOC);

// ── Reservation Status ─────────────────────────────────────────────────────
$resStmt = $pdo->query(
    "SELECT status, COUNT(*) as cnt FROM reservations GROUP BY status ORDER BY cnt DESC"
);
$resRows = $resStmt->fetchAll(PDO::FETCH_ASSOC);

// ── Top Products ───────────────────────────────────────────────────────────
$topProdStmt = $pdo->query(
    "SELECT p.name, p.category, SUM(pti.quantity) as total_qty, SUM(pti.subtotal) as total_revenue
     FROM pos_transaction_items pti
     JOIN products p ON pti.product_id = p.id
     GROUP BY pti.product_id ORDER BY total_revenue DESC LIMIT 10"
);
$topProducts = $topProdStmt->fetchAll(PDO::FETCH_ASSOC);

// ── Customer Growth — last 6 months ───────────────────────────────────────
$custGrowthStmt = $pdo->query(
    "SELECT DATE_FORMAT(created_at,'%b %Y') as label, COUNT(*) as cnt
     FROM customers
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
     GROUP BY DATE_FORMAT(created_at,'%Y-%m'), label ORDER BY MIN(created_at) ASC"
);
$custGrowthRows   = $custGrowthStmt->fetchAll(PDO::FETCH_ASSOC);
$custGrowthLabels = array_column($custGrowthRows, 'label');
$custGrowthCounts = array_map(fn($r) => (int)$r['cnt'], $custGrowthRows);

// ── Low Stock Products ─────────────────────────────────────────────────────
$lowStockStmt = $pdo->query(
    "SELECT name, category, stock FROM products WHERE stock > 0 AND stock <= 10 ORDER BY stock ASC LIMIT 10"
);
$lowStockItems = $lowStockStmt->fetchAll(PDO::FETCH_ASSOC);

$chartColors = ['#dc2626','#2563eb','#16a34a','#d97706','#7c3aed','#0891b2','#be185d','#65a30d','#ea580c','#0284c7'];
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - Manson Chua Motor Parts</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../../css/main.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>.sidebar { height: calc(100vh - 64px); }</style>
</head>
<body class="bg-gray-50 dark:bg-gray-900">

<!-- NAV -->
<nav class="fixed top-0 left-0 right-0 z-50 bg-white dark:bg-gray-800 shadow-lg border-b-4 border-red-600 h-16">
    <div class="max-w-full px-4 w-full h-full flex justify-between items-center">
        <div class="flex items-center gap-3">
            <button id="sidebarToggle" class="md:hidden text-gray-600 dark:text-gray-300"><i class="fas fa-bars text-xl"></i></button>
            <div class="bg-red-600 text-white p-2 rounded-lg font-bold"><i class="fas fa-chart-pie"></i></div>
            <h1 class="text-xl font-bold text-black dark:text-white hidden sm:block">Analytics</h1>
        </div>
        <a href="dashboard.php" class="text-sm text-gray-500 dark:text-gray-400 hover:text-red-600 transition"><i class="fas fa-arrow-left mr-1"></i>Dashboard</a>
    </div>
</nav>

<!-- SIDEBAR -->
<?php require_once __DIR__ . '/../../includes/admin-sidebar.php'; ?>

<!-- MAIN -->
<main class="admin-main-content px-6">

    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-black dark:text-white">Analytics Overview</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">All-time performance metrics and trends</p>
        </div>
    </div>

    <!-- KPI CARDS -->
    <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4 border-l-4 border-red-600">
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase font-semibold">Total Revenue</p>
            <p class="text-xl font-bold text-black dark:text-white mt-1">&#8369;<?php echo number_format($totalRevenue, 2); ?></p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4 border-l-4 border-blue-500">
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase font-semibold">Transactions</p>
            <p class="text-xl font-bold text-black dark:text-white mt-1"><?php echo number_format($totalTxns); ?></p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4 border-l-4 border-green-500">
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase font-semibold">Avg. Sale Value</p>
            <p class="text-xl font-bold text-black dark:text-white mt-1">&#8369;<?php echo number_format($avgTxnVal, 2); ?></p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4 border-l-4 border-yellow-500">
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase font-semibold">Items Sold</p>
            <p class="text-xl font-bold text-black dark:text-white mt-1"><?php echo number_format($totalItemsSold); ?></p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4 border-l-4 border-purple-500">
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase font-semibold">Customers</p>
            <p class="text-xl font-bold text-black dark:text-white mt-1"><?php echo number_format($totalCustomers); ?></p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4 border-l-4 border-cyan-500">
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase font-semibold">Active Products</p>
            <p class="text-xl font-bold text-black dark:text-white mt-1"><?php echo number_format($totalProducts); ?></p>
        </div>
    </div>

    <!-- ROW 1: Monthly Revenue + Customer Growth -->
    <div class="grid md:grid-cols-2 gap-5 mb-5">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-5">
            <h3 class="font-bold text-black dark:text-white mb-4">Monthly Revenue (Last 6 Months)</h3>
            <?php if (empty($monthlyRows)): ?>
            <div class="text-center py-10 text-gray-400"><i class="fas fa-chart-line text-4xl mb-2"></i><p>No data yet</p></div>
            <?php else: ?>
            <div class="h-56"><canvas id="monthlyRevenueChart"></canvas></div>
            <?php endif; ?>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-5">
            <h3 class="font-bold text-black dark:text-white mb-4">New Customers (Last 6 Months)</h3>
            <?php if (empty($custGrowthRows)): ?>
            <div class="text-center py-10 text-gray-400"><i class="fas fa-users text-4xl mb-2"></i><p>No data yet</p></div>
            <?php else: ?>
            <div class="h-56"><canvas id="customerGrowthChart"></canvas></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ROW 2: Category Revenue + Payment Method + Reservation Status -->
    <div class="grid md:grid-cols-3 gap-5 mb-5">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-5">
            <h3 class="font-bold text-black dark:text-white mb-4">Revenue by Category</h3>
            <?php if (empty($catRevRows)): ?>
            <div class="text-center py-10 text-gray-400"><i class="fas fa-chart-pie text-4xl mb-2"></i><p>No data yet</p></div>
            <?php else: ?>
            <div class="h-52 max-w-[220px] mx-auto"><canvas id="categoryRevenueChart"></canvas></div>
            <?php endif; ?>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-5">
            <h3 class="font-bold text-black dark:text-white mb-4">Payment Methods</h3>
            <?php if (empty($payRows)): ?>
            <div class="text-center py-10 text-gray-400"><i class="fas fa-credit-card text-4xl mb-2"></i><p>No data yet</p></div>
            <?php else: ?>
            <div class="h-52 max-w-[220px] mx-auto"><canvas id="paymentChart"></canvas></div>
            <?php endif; ?>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-5">
            <h3 class="font-bold text-black dark:text-white mb-4">Reservation Status</h3>
            <?php if (empty($resRows)): ?>
            <div class="text-center py-10 text-gray-400"><i class="fas fa-calendar-check text-4xl mb-2"></i><p>No data yet</p></div>
            <?php else: ?>
            <div class="h-52 max-w-[220px] mx-auto"><canvas id="reservationChart"></canvas></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ROW 3: Top Products + Low Stock -->
    <div class="grid md:grid-cols-2 gap-5 mb-5">
        <!-- Top Products -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow overflow-hidden">
            <div class="p-4 border-b border-gray-100 dark:border-gray-700 flex items-center gap-2">
                <i class="fas fa-trophy text-yellow-500"></i>
                <h3 class="font-bold text-black dark:text-white">Top Products by Revenue</h3>
            </div>
            <?php if (empty($topProducts)): ?>
            <div class="text-center py-10 text-gray-400"><p>No sales data yet</p></div>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="text-left p-3 text-gray-500 dark:text-gray-400 font-semibold">#</th>
                            <th class="text-left p-3 text-gray-500 dark:text-gray-400 font-semibold">Product</th>
                            <th class="text-left p-3 text-gray-500 dark:text-gray-400 font-semibold">Qty</th>
                            <th class="text-left p-3 text-gray-500 dark:text-gray-400 font-semibold">Revenue</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        <?php foreach ($topProducts as $i => $prod): ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                            <td class="p-3 text-gray-400 font-bold"><?php echo $i+1; ?></td>
                            <td class="p-3">
                                <p class="font-semibold text-black dark:text-white text-xs"><?php echo htmlspecialchars($prod['name']); ?></p>
                                <p class="text-xs text-gray-400"><?php echo htmlspecialchars($prod['category']); ?></p>
                            </td>
                            <td class="p-3 text-gray-600 dark:text-gray-400"><?php echo number_format($prod['total_qty']); ?></td>
                            <td class="p-3 font-bold text-red-600">&#8369;<?php echo number_format($prod['total_revenue'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <!-- Low Stock -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow overflow-hidden">
            <div class="p-4 border-b border-gray-100 dark:border-gray-700 flex items-center gap-2">
                <i class="fas fa-exclamation-triangle text-yellow-500"></i>
                <h3 class="font-bold text-black dark:text-white">Low Stock Alert</h3>
                <span class="ml-auto text-xs text-gray-400">Stock &le; 10</span>
            </div>
            <?php if (empty($lowStockItems)): ?>
            <div class="text-center py-10 text-green-500"><i class="fas fa-check-circle text-4xl mb-2"></i><p class="text-sm font-semibold">All products are sufficiently stocked</p></div>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="text-left p-3 text-gray-500 dark:text-gray-400 font-semibold">Product</th>
                            <th class="text-left p-3 text-gray-500 dark:text-gray-400 font-semibold">Category</th>
                            <th class="text-left p-3 text-gray-500 dark:text-gray-400 font-semibold">Stock</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        <?php foreach ($lowStockItems as $item): ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                            <td class="p-3 font-semibold text-black dark:text-white text-xs"><?php echo htmlspecialchars($item['name']); ?></td>
                            <td class="p-3 text-gray-500 text-xs"><?php echo htmlspecialchars($item['category']); ?></td>
                            <td class="p-3">
                                <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo $item['stock'] <= 3 ? 'bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300' : 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900 dark:text-yellow-300'; ?>">
                                    <?php echo $item['stock']; ?> left
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Monthly Sales Count Bar -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-5 mb-5">
        <h3 class="font-bold text-black dark:text-white mb-4">Monthly Transaction Count (Last 6 Months)</h3>
        <?php if (empty($monthlyRows)): ?>
        <div class="text-center py-8 text-gray-400"><p>No data yet</p></div>
        <?php else: ?>
        <div class="h-48"><canvas id="monthlyCntChart"></canvas></div>
        <?php endif; ?>
    </div>

</main>

<script>
// Sidebar toggle
const sidebar = document.getElementById('sidebar');
document.getElementById('sidebarToggle')?.addEventListener('click', () => {
    sidebar?.classList.toggle('-translate-x-full');
});
window.addEventListener('resize', () => {
    if (!sidebar) return;
    if (window.innerWidth >= 768) sidebar.classList.remove('-translate-x-full');
    else sidebar.classList.add('-translate-x-full');
});

const COLORS = <?php echo json_encode($chartColors); ?>;

// Monthly Revenue
<?php if (!empty($monthlyRows)): ?>
new Chart(document.getElementById('monthlyRevenueChart'), {
    type: 'line',
    data: {
        labels: <?php echo json_encode($monthlyLabels); ?>,
        datasets: [{
            label: '₱ Revenue',
            data: <?php echo json_encode($monthlyRevenue); ?>,
            borderColor: '#dc2626',
            backgroundColor: 'rgba(220,38,38,0.1)',
            borderWidth: 2,
            pointBackgroundColor: '#dc2626',
            fill: true,
            tension: 0.4
        }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});
<?php endif; ?>

// Customer Growth
<?php if (!empty($custGrowthRows)): ?>
new Chart(document.getElementById('customerGrowthChart'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($custGrowthLabels); ?>,
        datasets: [{
            label: 'New Customers',
            data: <?php echo json_encode($custGrowthCounts); ?>,
            backgroundColor: 'rgba(37,99,235,0.8)',
            borderColor: '#2563eb',
            borderWidth: 1,
            borderRadius: 4
        }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
});
<?php endif; ?>

// Category Revenue
<?php if (!empty($catRevRows)): ?>
new Chart(document.getElementById('categoryRevenueChart'), {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_column($catRevRows, 'category')); ?>,
        datasets: [{ data: <?php echo json_encode(array_map(fn($r) => round($r['revenue'],2), $catRevRows)); ?>, backgroundColor: COLORS }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } } } }
});
<?php endif; ?>

// Payment Methods
<?php if (!empty($payRows)): ?>
new Chart(document.getElementById('paymentChart'), {
    type: 'pie',
    data: {
        labels: <?php echo json_encode(array_column($payRows, 'payment_method')); ?>,
        datasets: [{ data: <?php echo json_encode(array_column($payRows, 'cnt')); ?>, backgroundColor: COLORS }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } } } }
});
<?php endif; ?>

// Reservation Status
<?php if (!empty($resRows)): ?>
new Chart(document.getElementById('reservationChart'), {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_column($resRows, 'status')); ?>,
        datasets: [{ data: <?php echo json_encode(array_column($resRows, 'cnt')); ?>, backgroundColor: COLORS }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } } } }
});
<?php endif; ?>

// Monthly Transaction Count
<?php if (!empty($monthlyRows)): ?>
new Chart(document.getElementById('monthlyCntChart'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($monthlyLabels); ?>,
        datasets: [{
            label: 'Transactions',
            data: <?php echo json_encode($monthlyCounts); ?>,
            backgroundColor: 'rgba(220,38,38,0.75)',
            borderColor: '#dc2626',
            borderWidth: 1,
            borderRadius: 4
        }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
});
<?php endif; ?>
</script>
</body>
</html>
