<?php
ob_start();
require_once '../../config/db.php';

if (!checkSession() || !in_array($_SESSION['user_type'], ['manager', 'admin'])) {
    ob_end_clean();
    header('Location: /pages/public/admin-login.php');
    exit();
}

$liveRefreshSeconds = 60;

$todayTxn = 0; $todayRevenue = 0; $monthRevenue = 0;
$pendingReservations = 0; $lowStock = 0; $totalWorkers = 0;
$recentSales = []; $pendingList = []; $dailyRows = [];

$errors = [];
try { $todayTxn = (int)$pdo->query("SELECT COUNT(*) FROM pos_transactions WHERE DATE(transaction_date) = CURDATE()")->fetchColumn(); } catch(Exception $e){ $errors[] = 'todayTxn: ' . $e->getMessage(); }
try { $todayRevenue = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM pos_transactions WHERE DATE(transaction_date) = CURDATE()")->fetchColumn(); } catch(Exception $e){ $errors[] = 'todayRevenue: ' . $e->getMessage(); }
try { $monthRevenue = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM pos_transactions WHERE MONTH(transaction_date)=MONTH(CURDATE()) AND YEAR(transaction_date)=YEAR(CURDATE())")->fetchColumn(); } catch(Exception $e){ $errors[] = 'monthRevenue: ' . $e->getMessage(); }
try { $pendingReservations = (int)$pdo->query("SELECT COUNT(*) FROM reservations WHERE status='pending'")->fetchColumn(); } catch(Exception $e){ $errors[] = 'pendingRes: ' . $e->getMessage(); }
try { $lowStock = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock > 0 AND stock <= 10")->fetchColumn(); } catch(Exception $e){ $errors[] = 'lowStock: ' . $e->getMessage(); }
try { $totalWorkers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE user_type='manager' OR user_type='cashier'")->fetchColumn(); } catch(Exception $e){ $errors[] = 'workers: ' . $e->getMessage(); }
try { $recentSales = $pdo->query("SELECT id, customer_name, total_amount, payment_method, transaction_date FROM pos_transactions ORDER BY transaction_date DESC LIMIT 8")->fetchAll(PDO::FETCH_ASSOC); } catch(Exception $e){ $errors[] = 'recentSales: ' . $e->getMessage(); }
try {
    $pendingList = $pdo->query("SELECT r.id, r.total_amount, r.pickup_date, r.customer_name
                                FROM reservations r
                                WHERE r.status='pending'
                                ORDER BY r.created_at DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e){}
try {
    $dailyRows = $pdo->query("SELECT DATE(transaction_date) as d, COALESCE(SUM(total_amount),0) as t
                              FROM pos_transactions WHERE transaction_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                              GROUP BY DATE(transaction_date) ORDER BY d ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e){}

$dailyLabels = [];
$dailyTotals = [];
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-$i days"));
    $dailyLabels[] = date('M d', strtotime($day));
    $dailyTotals[] = 0;
}
foreach ($dailyRows as $row) {
    $label = date('M d', strtotime($row['d']));
    $index = array_search($label, $dailyLabels);
    if ($index !== false) {
        $dailyTotals[$index] = round((float)$row['t'], 2);
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Dashboard - Manson Chua Motor Parts</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../../css/main.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-50 dark:bg-gray-900">
    <nav class="fixed top-0 left-0 right-0 z-50 bg-white dark:bg-gray-800 shadow-lg border-b-4 border-orange-600 h-16 flex items-center px-4">
        <div class="w-full flex justify-between items-center">
            <div class="flex items-center gap-3">
                <button id="sidebarToggle" class="md:hidden p-2 text-gray-700 dark:text-white"><i class="fas fa-bars text-xl"></i></button>
                <div class="bg-orange-600 text-white p-2 rounded-lg font-bold"><i class="fas fa-cogs"></i></div>
                <h1 class="text-lg md:text-xl font-bold text-black dark:text-white">Manager Dashboard</h1>
            </div>
            <div class="flex items-center gap-3">
                <button onclick="logout()" class="px-3 py-1.5 text-sm bg-orange-600 text-white rounded-lg hover:bg-orange-700 transition">
                    <i class="fas fa-sign-out-alt mr-1"></i>Logout
                </button>
            </div>
        </div>
    </nav>

    <?php
    // Set dashboard link for manager context
    $dashboardLink = 'dashboard.php';
    require_once __DIR__ . '/../../includes/admin-sidebar.php';
    ?>

    <div id="sidebarOverlay" class="admin-sidebar-overlay fixed inset-0 bg-black/50 hidden md:hidden z-30" style="top: 64px;"></div>

    <main class="mt-16 md:ml-64 p-4 md:p-6">
        <div class="mb-6">
            <h2 class="text-2xl md:text-3xl font-bold text-black dark:text-white">Operations Overview</h2>
            <p class="text-gray-600 dark:text-gray-400"><?php echo date('l, F d, Y'); ?></p>
            <p class="text-xs text-gray-400 mt-1"><i class="fas fa-signal mr-1"></i>Live refresh every <?php echo $liveRefreshSeconds; ?>s</p>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4">
                <p class="text-xs text-gray-500">Today Sales</p>
                <p class="text-2xl font-bold text-black dark:text-white"><?php echo $todayTxn; ?></p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4">
                <p class="text-xs text-gray-500">Today Revenue</p>
                <p class="text-2xl font-bold text-orange-600">₱<?php echo number_format($todayRevenue, 2); ?></p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4">
                <p class="text-xs text-gray-500">Month Revenue</p>
                <p class="text-2xl font-bold text-black dark:text-white">₱<?php echo number_format($monthRevenue, 2); ?></p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4">
                <p class="text-xs text-gray-500">Pending Reservations</p>
                <p class="text-2xl font-bold text-yellow-600"><?php echo $pendingReservations; ?></p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4">
                <p class="text-xs text-gray-500">Low Stock / Workers</p>
                <p class="text-2xl font-bold text-black dark:text-white"><?php echo $lowStock; ?> / <?php echo $totalWorkers; ?></p>
            </div>
        </div>

        <div class="grid lg:grid-cols-2 gap-6 mb-6">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-5">
                <h3 class="font-bold text-black dark:text-white mb-4">Sales Trend (Last 7 Days)</h3>
                <canvas id="salesChart"></canvas>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-5">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="font-bold text-black dark:text-white">Pending Reservations</h3>
                    <a href="../admin/reservations.php" class="text-orange-600 text-sm hover:underline">Manage</a>
                </div>
                <?php if (empty($pendingList)): ?>
                    <p class="text-gray-400 text-sm">No pending reservations.</p>
                <?php else: ?>
                    <div class="space-y-2">
                        <?php foreach ($pendingList as $res): ?>
                            <div class="p-3 rounded-lg bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 flex justify-between items-center">
                                <div>
                                    <p class="text-sm font-semibold text-black dark:text-white">#<?php echo str_pad($res['id'], 5, '0', STR_PAD_LEFT); ?> · <?php echo htmlspecialchars($res['customer_name'] ?? 'Customer'); ?></p>
                                    <p class="text-xs text-gray-500">₱<?php echo number_format($res['total_amount'], 2); ?><?php echo $res['pickup_date'] ? ' · ' . date('M d, Y', strtotime($res['pickup_date'])) : ''; ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-xl shadow overflow-hidden">
            <div class="p-4 border-b border-gray-100 dark:border-gray-700 flex justify-between items-center">
                <h3 class="font-bold text-black dark:text-white">Recent POS Transactions</h3>
                <a href="../admin/sales-report.php" class="text-orange-600 text-sm hover:underline">View full report</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="text-left p-3 text-gray-600 dark:text-gray-400">TXN #</th>
                            <th class="text-left p-3 text-gray-600 dark:text-gray-400">Customer</th>
                            <th class="text-left p-3 text-gray-600 dark:text-gray-400">Payment</th>
                            <th class="text-left p-3 text-gray-600 dark:text-gray-400">Total</th>
                            <th class="text-left p-3 text-gray-600 dark:text-gray-400">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        <?php if (empty($recentSales)): ?>
                            <tr><td colspan="5" class="p-4 text-center text-gray-400">No transactions yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentSales as $sale): ?>
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                                    <td class="p-3 font-semibold text-black dark:text-white">#<?php echo str_pad($sale['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                    <td class="p-3 text-gray-700 dark:text-gray-300"><?php echo htmlspecialchars($sale['customer_name'] ?? 'Walk-in'); ?></td>
                                    <td class="p-3 text-gray-600 dark:text-gray-400"><?php echo ucfirst($sale['payment_method']); ?></td>
                                    <td class="p-3 font-bold text-orange-600">₱<?php echo number_format($sale['total_amount'], 2); ?></td>
                                    <td class="p-3 text-gray-500 dark:text-gray-400"><?php echo date('M d, Y h:i A', strtotime($sale['transaction_date'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script src="../../js/main.js"></script>
    <script>
        new Sidebar();

        new Chart(document.getElementById('salesChart'), {
            type: 'line',
            data: {
                labels: <?php echo json_encode($dailyLabels); ?>,
                datasets: [{
                    label: 'Revenue (₱)',
                    data: <?php echo json_encode($dailyTotals); ?>,
                    borderColor: '#ea580c',
                    backgroundColor: 'rgba(234, 88, 12, 0.1)',
                    fill: true,
                    tension: 0.35,
                    pointRadius: 4
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } }
            }
        });

        async function logout() {
            await fetch('../../api/auth.php?action=logout', { method: 'POST' });
            window.location.href = '../../index.php';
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
