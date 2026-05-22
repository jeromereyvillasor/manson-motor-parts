<?php
ob_start();
require_once '../../config/db.php';
if (!checkSession() || $_SESSION['user_type'] !== 'admin') {
    ob_end_clean();
    redirectToAdminLogin();
}

$orders = [];
try {
    $stmt = $pdo->prepare('SELECT id, worker_id, total_amount, transaction_date, status FROM pos_transactions ORDER BY transaction_date DESC');
    $stmt->execute();
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    $orders = [];
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders - Manson Chua Motor Parts</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../../css/main.css" rel="stylesheet">
</head>
<body class="bg-gray-50 dark:bg-gray-900">
<nav class="fixed top-0 left-0 right-0 z-50 bg-white dark:bg-gray-800 shadow-lg border-b-4 border-red-600 h-16 flex items-center">
    <div class="max-w-full px-4 w-full">
        <div class="flex justify-between items-center h-16">
            <button id="sidebarToggle" class="md:hidden p-2"><i class="fas fa-bars text-2xl text-gray-700 dark:text-white"></i></button>
            <div class="flex items-center gap-2">
                <div class="bg-red-600 text-white p-2 rounded-lg font-bold"><i class="fas fa-shopping-cart"></i></div>
                <h1 class="text-xl font-bold text-black dark:text-white hidden sm:block">Orders</h1>
            </div>
        </div>
    </div>
</nav>

<?php require_once __DIR__ . '/../../includes/admin-sidebar.php'; ?>

<main class="admin-main-content px-8">
    <h1 class="text-3xl font-bold text-black dark:text-white mb-8">Orders Management</h1>
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-100 dark:bg-gray-700">
                <tr>
                    <th class="px-6 py-3 text-left text-gray-700 dark:text-gray-300 font-bold">Order ID</th>
                    <th class="px-6 py-3 text-left text-gray-700 dark:text-gray-300 font-bold">Worker</th>
                    <th class="px-6 py-3 text-left text-gray-700 dark:text-gray-300 font-bold">Amount</th>
                    <th class="px-6 py-3 text-left text-gray-700 dark:text-gray-300 font-bold">Date</th>
                    <th class="px-6 py-3 text-left text-gray-700 dark:text-gray-300 font-bold">Status</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="5" class="px-6 py-6 text-center text-gray-500 dark:text-gray-400">No orders found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                            <td class="px-6 py-4"><strong>#<?php echo (int)$order['id']; ?></strong></td>
                            <td class="px-6 py-4 text-gray-600 dark:text-gray-400">Worker <?php echo (int)$order['worker_id']; ?></td>
                            <td class="px-6 py-4 font-bold text-black dark:text-white">₱<?php echo number_format((float)$order['total_amount'], 2); ?></td>
                            <td class="px-6 py-4 text-gray-600 dark:text-gray-400"><?php echo date('M d, Y', strtotime((string)$order['transaction_date'])); ?></td>
                            <td class="px-6 py-4"><span class="badge badge-success"><?php echo htmlspecialchars(ucfirst((string)$order['status'])); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script src="../../js/main.js"></script>
</body>
</html>
