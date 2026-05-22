<?php
ob_start();
require_once '../../config/db.php';
if (!checkSession() || !in_array($_SESSION['user_type'], ['admin', 'manager'])) {
    ob_end_clean();
    redirectToAdminLogin();
}

$dashboardLink = $_SESSION['user_type'] === 'manager' ? '../manager/dashboard.php' : 'dashboard.php';
$accent = $_SESSION['user_type'] === 'manager' ? 'orange' : 'red';
$printMode = (($_GET['print'] ?? '0') === '1');

// Summary stats — wrapped in try/catch for safety
$today = ['total'=>0,'cnt'=>0]; $month = ['total'=>0,'cnt'=>0]; $all = ['total'=>0,'cnt'=>0];
$topProducts = []; $dailySales = []; $recentTransactions = []; $categoryRevenue = [];

try { $today = $pdo->query("SELECT COALESCE(SUM(total_amount),0) as total, COUNT(*) as cnt FROM pos_transactions WHERE DATE(transaction_date) = CURDATE()")->fetch(PDO::FETCH_ASSOC); } catch(Exception $e){}
try { $month = $pdo->query("SELECT COALESCE(SUM(total_amount),0) as total, COUNT(*) as cnt FROM pos_transactions WHERE MONTH(transaction_date) = MONTH(CURDATE()) AND YEAR(transaction_date) = YEAR(CURDATE())")->fetch(PDO::FETCH_ASSOC); } catch(Exception $e){}
try { $all = $pdo->query("SELECT COALESCE(SUM(total_amount),0) as total, COUNT(*) as cnt FROM pos_transactions")->fetch(PDO::FETCH_ASSOC); } catch(Exception $e){}
try { $topProducts = $pdo->query("SELECT p.name, p.category, SUM(i.quantity) as total_qty, SUM(i.subtotal) as total_revenue FROM pos_transaction_items i JOIN products p ON i.product_id = p.id GROUP BY i.product_id ORDER BY total_revenue DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC); } catch(Exception $e){}
try { $dailySales = $pdo->query("SELECT DATE(transaction_date) as date, SUM(total_amount) as total, COUNT(*) as cnt FROM pos_transactions WHERE transaction_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(transaction_date) ORDER BY date ASC")->fetchAll(PDO::FETCH_ASSOC); } catch(Exception $e){}
try { $recentTransactions = $pdo->query("SELECT t.*, u.name as worker_name FROM pos_transactions t LEFT JOIN users u ON t.worker_id = u.id ORDER BY transaction_date DESC LIMIT 15")->fetchAll(PDO::FETCH_ASSOC); } catch(Exception $e){}
try { $categoryRevenue = $pdo->query("SELECT p.category, SUM(i.subtotal) as revenue FROM pos_transaction_items i JOIN products p ON i.product_id = p.id GROUP BY p.category ORDER BY revenue DESC")->fetchAll(PDO::FETCH_ASSOC); } catch(Exception $e){}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Report - Manson Chua Motor Parts</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../../css/main.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .sidebar { height: calc(100vh - 64px); }
        @media print {
            nav, aside, #sidebarToggle, #printActions { display: none !important; }
            main { margin: 0 !important; padding: 0 !important; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body class="bg-gray-50 dark:bg-gray-900">

<?php if (!$printMode): ?>
<nav class="fixed top-0 left-0 right-0 z-50 bg-white dark:bg-gray-800 shadow-lg border-b-4 border-<?php echo $accent; ?>-600 h-16 flex items-center px-4">
    <div class="w-full flex justify-between items-center">
        <div class="flex items-center gap-3">
            <button id="sidebarToggle" class="md:hidden p-2"><i class="fas fa-bars text-2xl text-gray-700 dark:text-white"></i></button>
            <div class="flex items-center gap-2">
                <div class="bg-<?php echo $accent; ?>-600 text-white p-2 rounded-lg font-bold"><i class="fas fa-chart-bar"></i></div>
                <span class="font-bold text-black dark:text-white hidden sm:block">Sales Report</span>
            </div>
        </div>
        <div class="flex items-center gap-3" id="printActions">
            <button onclick="window.print()" class="px-3 py-1.5 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg text-sm font-medium hover:border-red-500 transition"><i class="fas fa-print mr-1"></i>Print</button>
            <a href="sales-report.php?print=1" class="px-3 py-1.5 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg text-sm font-medium hover:border-red-500 transition"><i class="fas fa-file-alt mr-1"></i>Print Mode</a>
        </div>
    </div>
</nav>

<?php require_once __DIR__ . '/../../includes/admin-sidebar.php'; ?>
<?php endif; ?>

<main class="<?php echo $printMode ? 'px-4 md:px-6' : 'admin-main-content px-4 md:px-6'; ?>">
    <!-- Summary Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-5">
            <div class="flex items-center gap-3 mb-2">
                <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900 rounded-lg flex items-center justify-center"><i class="fas fa-calendar-day text-blue-600"></i></div>
                <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Today's Sales</p>
            </div>
            <p class="text-3xl font-bold text-black dark:text-white">₱<?php echo number_format($today['total'], 2); ?></p>
            <p class="text-xs text-gray-500 mt-1"><?php echo $today['cnt']; ?> transaction(s)</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-5">
            <div class="flex items-center gap-3 mb-2">
                <div class="w-10 h-10 bg-green-100 dark:bg-green-900 rounded-lg flex items-center justify-center"><i class="fas fa-calendar-alt text-green-600"></i></div>
                <p class="text-sm font-medium text-gray-600 dark:text-gray-400">This Month</p>
            </div>
            <p class="text-3xl font-bold text-black dark:text-white">₱<?php echo number_format($month['total'], 2); ?></p>
            <p class="text-xs text-gray-500 mt-1"><?php echo $month['cnt']; ?> transaction(s)</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-5">
            <div class="flex items-center gap-3 mb-2">
                <div class="w-10 h-10 bg-red-100 dark:bg-red-900 rounded-lg flex items-center justify-center"><i class="fas fa-peso-sign text-red-600"></i></div>
                <p class="text-sm font-medium text-gray-600 dark:text-gray-400">All Time</p>
            </div>
            <p class="text-3xl font-bold text-black dark:text-white">₱<?php echo number_format($all['total'], 2); ?></p>
            <p class="text-xs text-gray-500 mt-1"><?php echo $all['cnt']; ?> transaction(s)</p>
        </div>
    </div>

    <!-- Charts -->
    <div class="grid md:grid-cols-2 gap-6 mb-6">
        <!-- Daily Sales Chart -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-5">
            <h3 class="font-bold text-black dark:text-white mb-4">Daily Sales (Last 7 Days)</h3>
            <?php if (empty($dailySales)): ?>
            <div class="text-center py-8 text-gray-400"><i class="fas fa-chart-line text-4xl mb-2"></i><p>No sales data yet</p></div>
            <?php else: ?>
            <div class="h-52">
                <canvas id="dailyChart"></canvas>
            </div>
            <?php endif; ?>
        </div>

        <!-- Category Revenue -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-5">
            <h3 class="font-bold text-black dark:text-white mb-4">Revenue by Category</h3>
            <?php if (empty($categoryRevenue)): ?>
            <div class="text-center py-8 text-gray-400"><i class="fas fa-chart-pie text-4xl mb-2"></i><p>No sales data yet</p></div>
            <?php else: ?>
            <div class="h-52 max-w-[260px] mx-auto">
                <canvas id="categoryChart"></canvas>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="grid md:grid-cols-2 gap-6 mb-6">
        <!-- Top Products -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow overflow-hidden">
            <div class="p-4 border-b border-gray-100 dark:border-gray-700">
                <h3 class="font-bold text-black dark:text-white">Top Products by Revenue</h3>
            </div>
            <?php if (empty($topProducts)): ?>
            <div class="text-center py-8 text-gray-400"><p>No sales data yet</p></div>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">#</th>
                            <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Product</th>
                            <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Qty Sold</th>
                            <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Revenue</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        <?php foreach ($topProducts as $i => $prod): ?>
                        <tr>
                            <td class="p-3 text-gray-500"><?php echo $i+1; ?></td>
                            <td class="p-3">
                                <p class="font-semibold text-black dark:text-white"><?php echo htmlspecialchars($prod['name']); ?></p>
                                <p class="text-xs text-gray-400"><?php echo $prod['category']; ?></p>
                            </td>
                            <td class="p-3 text-gray-600 dark:text-gray-400"><?php echo number_format($prod['total_qty']); ?></td>
                            <td class="p-3 font-bold text-red-600">₱<?php echo number_format($prod['total_revenue'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <!-- Recent Transactions -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow overflow-hidden">
            <div class="p-4 border-b border-gray-100 dark:border-gray-700">
                <h3 class="font-bold text-black dark:text-white">Recent Transactions</h3>
            </div>
            <?php if (empty($recentTransactions)): ?>
            <div class="text-center py-8 text-gray-400"><p>No transactions yet</p></div>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">TXN #</th>
                            <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Customer</th>
                            <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Total</th>
                            <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Payment</th>
                            <th class="text-left p-3 text-gray-600 dark:text-gray-400 font-semibold">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        <?php foreach ($recentTransactions as $txn): ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                            <td class="p-3 font-bold text-black dark:text-white">#<?php echo str_pad($txn['id'],5,'0',STR_PAD_LEFT); ?></td>
                            <td class="p-3 text-gray-600 dark:text-gray-400"><?php echo htmlspecialchars($txn['customer_name'] ?? 'Walk-in'); ?></td>
                            <td class="p-3 font-bold text-red-600">₱<?php echo number_format($txn['total_amount'],2); ?></td>
                            <td class="p-3 text-gray-600 dark:text-gray-400 capitalize"><?php echo $txn['payment_method']; ?></td>
                            <td class="p-3 text-gray-500 text-xs"><?php echo date('M d Y, h:i A', strtotime($txn['transaction_date'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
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

// Daily Chart
<?php if (!empty($dailySales)): ?>
const dailyCtx = document.getElementById('dailyChart').getContext('2d');
new Chart(dailyCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_map(fn($r) => date('M d', strtotime($r['date'])), $dailySales)); ?>,
        datasets: [{
            label: 'Sales (₱)',
            data: <?php echo json_encode(array_map(fn($r) => round($r['total'], 2), $dailySales)); ?>,
            backgroundColor: 'rgba(220,38,38,0.8)',
            borderColor: 'rgb(220,38,38)',
            borderWidth: 1,
            borderRadius: 4,
        }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});
<?php endif; ?>

// Category Chart
<?php if (!empty($categoryRevenue)): ?>
const catCtx = document.getElementById('categoryChart').getContext('2d');
new Chart(catCtx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_column($categoryRevenue, 'category')); ?>,
        datasets: [{
            data: <?php echo json_encode(array_map(fn($r) => round($r['revenue'], 2), $categoryRevenue)); ?>,
            backgroundColor: ['#7c3e3e','#2563eb','#16a34a','#d97706','#7c3aed','#0891b2','#be185d','#65a30d'],
        }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } } }
});
<?php endif; ?>
</script>
</body>
</html>
