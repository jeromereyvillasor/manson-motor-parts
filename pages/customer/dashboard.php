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
$customerId = $_SESSION['user_id'];
$userName   = $_SESSION['user_name'];
$liveRefreshSeconds = 90;

// Stats
$resStmt = $pdo->prepare('SELECT status, COUNT(*) as cnt FROM reservations WHERE customer_id = ? GROUP BY status');
$resStmt->execute([$customerId]);
$resCounts = ['pending'=>0,'approved'=>0,'rejected'=>0,'completed'=>0,'cancelled'=>0];
while ($row = $resStmt->fetch(PDO::FETCH_ASSOC)) $resCounts[$row['status']] = (int)$row['cnt'];
$totalRes = array_sum($resCounts);

// Recent reservations
$recentStmt = $pdo->prepare('
    SELECT r.id, r.status, r.pickup_date, r.total_amount, r.created_at, r.admin_notes,
           COUNT(ri.id) as item_count
    FROM reservations r
    LEFT JOIN reservation_items ri ON r.id = ri.reservation_id
    WHERE r.customer_id = ?
    GROUP BY r.id
    ORDER BY r.created_at DESC
    LIMIT 10
');
$recentStmt->execute([$customerId]);
$recentReservations = $recentStmt->fetchAll(PDO::FETCH_ASSOC);

// Cart count
$cartStmt = $pdo->prepare('SELECT SUM(quantity) as cnt FROM cart_items WHERE customer_id = ?');
$cartStmt->execute([$customerId]);
$cartCount = (int)($cartStmt->fetchColumn() ?? 0);

// Customer info
$custStmt = $pdo->prepare('SELECT * FROM customers WHERE id = ?');
$custStmt->execute([$customerId]);
$customer = $custStmt->fetch(PDO::FETCH_ASSOC);

$statusColors = ['pending'=>'bg-yellow-100 text-yellow-700 dark:bg-yellow-900 dark:text-yellow-300','approved'=>'bg-blue-100 text-blue-700 dark:bg-blue-900 dark:text-blue-300','rejected'=>'bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300','completed'=>'bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-300','cancelled'=>'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300'];
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account - Manson Chua Motor Parts</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../../css/main.css" rel="stylesheet">
</head>
<body class="bg-gray-50 dark:bg-gray-900">

<nav class="sticky top-0 z-50 bg-white dark:bg-gray-800 shadow-lg border-b-4 border-red-600">
    <div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between">
        <a href="../../index.php" class="flex items-center gap-2">
            <div class="bg-red-600 text-white p-2 rounded-lg font-bold"><i class="fas fa-motorcycle"></i></div>
            <span class="font-bold text-black dark:text-white hidden sm:block">Manson Chua</span>
        </a>
        <div class="flex items-center gap-3">
            <a href="cart.php" class="relative px-3 py-2 bg-red-600 text-white rounded-lg text-sm font-bold hover:bg-red-700 transition">
                <i class="fas fa-shopping-cart mr-1"></i>Cart (<?php echo $cartCount; ?>)
            </a>
            <a href="../public/products.php" class="text-sm text-gray-600 dark:text-gray-400 hover:text-red-600 font-medium"><i class="fas fa-store mr-1"></i>Shop</a>
            <button onclick="logout()" class="text-sm text-gray-600 dark:text-gray-400 hover:text-red-600 font-medium"><i class="fas fa-sign-out-alt mr-1"></i>Logout</button>
        </div>
    </div>
</nav>

<section class="bg-gradient-to-r from-red-600 to-red-800 text-white py-8 px-4">
    <div class="max-w-7xl mx-auto flex items-center gap-4">
        <div class="w-14 h-14 bg-white/20 rounded-full flex items-center justify-center text-2xl">
            <i class="fas fa-user"></i>
        </div>
        <div>
            <h1 class="text-2xl font-bold"><?php echo htmlspecialchars($userName); ?></h1>
            <p class="text-red-100 text-sm"><?php echo htmlspecialchars($customer['email'] ?? ''); ?> &bull; Customer since <?php echo date('M Y', strtotime($customer['created_at'] ?? 'now')); ?></p>
            <p class="text-red-100 text-xs mt-1"><i class="fas fa-signal mr-1"></i>Live refresh every <?php echo $liveRefreshSeconds; ?>s</p>
        </div>
    </div>
</section>

<main class="max-w-7xl mx-auto px-4 py-8">
    <!-- Stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <?php
        $stats = [
            ['Total Reservations', $totalRes, 'fa-calendar', 'bg-blue-100 text-blue-600 dark:bg-blue-900'],
            ['Pending', $resCounts['pending'], 'fa-clock', 'bg-yellow-100 text-yellow-600 dark:bg-yellow-900'],
            ['Approved', $resCounts['approved'], 'fa-check-circle', 'bg-green-100 text-green-600 dark:bg-green-900'],
            ['Completed', $resCounts['completed'], 'fa-flag-checkered', 'bg-purple-100 text-purple-600 dark:bg-purple-900'],
        ];
        foreach ($stats as [$label, $val, $icon, $color]):
        ?>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4 text-center">
            <div class="w-10 h-10 <?php echo $color; ?> rounded-lg flex items-center justify-center mx-auto mb-2">
                <i class="fas <?php echo $icon; ?>"></i>
            </div>
            <p class="text-2xl font-bold text-black dark:text-white"><?php echo $val; ?></p>
            <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo $label; ?></p>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Quick Actions -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
        <a href="../public/products.php" class="bg-white dark:bg-gray-800 rounded-xl shadow p-5 flex items-center gap-4 hover:shadow-lg transition hover:border-red-500 border-2 border-transparent">
            <div class="w-12 h-12 bg-red-100 dark:bg-red-900 rounded-xl flex items-center justify-center">
                <i class="fas fa-shopping-bag text-red-600 text-xl"></i>
            </div>
            <div>
                <p class="font-bold text-black dark:text-white">Browse Products</p>
                <p class="text-xs text-gray-500">Explore our catalog</p>
            </div>
        </a>
        <a href="cart.php" class="bg-white dark:bg-gray-800 rounded-xl shadow p-5 flex items-center gap-4 hover:shadow-lg transition hover:border-red-500 border-2 border-transparent">
            <div class="w-12 h-12 bg-orange-100 dark:bg-orange-900 rounded-xl flex items-center justify-center">
                <i class="fas fa-cart-shopping text-orange-600 text-xl"></i>
            </div>
            <div>
                <p class="font-bold text-black dark:text-white">My Cart</p>
                <p class="text-xs text-gray-500"><?php echo $cartCount; ?> item(s) waiting</p>
            </div>
        </a>
        <a href="reservation.php" class="bg-white dark:bg-gray-800 rounded-xl shadow p-5 flex items-center gap-4 hover:shadow-lg transition hover:border-red-500 border-2 border-transparent">
            <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900 rounded-xl flex items-center justify-center">
                <i class="fas fa-calendar-plus text-blue-600 text-xl"></i>
            </div>
            <div>
                <p class="font-bold text-black dark:text-white">New Reservation</p>
                <p class="text-xs text-gray-500">Pre-order parts</p>
            </div>
        </a>
    </div>

    <!-- Reservations Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow overflow-hidden">
        <div class="p-4 border-b border-gray-100 dark:border-gray-700 flex justify-between items-center">
            <h2 class="text-lg font-bold text-black dark:text-white"><i class="fas fa-list text-red-600 mr-2"></i>My Reservations</h2>
            <a href="reservation.php" class="px-4 py-2 bg-red-600 text-white rounded-lg text-sm font-bold hover:bg-red-700 transition">
                <i class="fas fa-plus mr-1"></i>New
            </a>
        </div>

        <?php if (empty($recentReservations)): ?>
        <div class="text-center py-12">
            <i class="fas fa-calendar-xmark text-gray-200 text-5xl mb-3"></i>
            <p class="text-gray-400 font-medium">No reservations yet</p>
            <a href="reservation.php" class="text-red-600 text-sm hover:underline">Make your first reservation →</a>
        </div>
        <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="text-left p-4 text-gray-600 dark:text-gray-400 font-semibold">Res. #</th>
                        <th class="text-left p-4 text-gray-600 dark:text-gray-400 font-semibold">Items</th>
                        <th class="text-left p-4 text-gray-600 dark:text-gray-400 font-semibold">Pickup Date</th>
                        <th class="text-left p-4 text-gray-600 dark:text-gray-400 font-semibold">Total</th>
                        <th class="text-left p-4 text-gray-600 dark:text-gray-400 font-semibold">Status</th>
                        <th class="text-left p-4 text-gray-600 dark:text-gray-400 font-semibold">Date</th>
                        <th class="text-left p-4 text-gray-600 dark:text-gray-400 font-semibold">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    <?php foreach ($recentReservations as $res): ?>
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                        <td class="p-4 font-bold text-black dark:text-white">#<?php echo str_pad($res['id'], 5, '0', STR_PAD_LEFT); ?></td>
                        <td class="p-4 text-gray-600 dark:text-gray-400"><?php echo $res['item_count']; ?> item(s)</td>
                        <td class="p-4 text-gray-600 dark:text-gray-400">
                            <?php echo $res['pickup_date'] ? date('M d, Y', strtotime($res['pickup_date'])) : '—'; ?>
                        </td>
                        <td class="p-4 font-bold text-red-600">₱<?php echo number_format($res['total_amount'], 2); ?></td>
                        <td class="p-4">
                            <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo $statusColors[$res['status']] ?? 'bg-gray-100 text-gray-600'; ?> capitalize">
                                <?php echo ucfirst($res['status']); ?>
                            </span>
                        </td>
                        <td class="p-4 text-gray-500 dark:text-gray-400 text-xs"><?php echo date('M d, Y', strtotime($res['created_at'])); ?></td>
                        <td class="p-4">
                            <?php if ($res['status'] === 'pending'): ?>
                            <button onclick="cancelRes(<?php echo $res['id']; ?>)" class="text-red-500 hover:text-red-700 text-xs font-medium">
                                <i class="fas fa-times mr-1"></i>Cancel
                            </button>
                            <?php elseif ($res['status'] === 'approved'): ?>
                            <span class="text-green-600 text-xs font-medium"><i class="fas fa-store mr-1"></i>Ready for pickup</span>
                            <?php elseif ($res['admin_notes']): ?>
                            <span class="text-gray-500 text-xs" title="<?php echo htmlspecialchars($res['admin_notes']); ?>">
                                <i class="fas fa-comment mr-1"></i>Has note
                            </span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</main>

<footer class="bg-black text-white py-6 px-4 mt-12 text-center text-gray-400 text-sm">
    <p>&copy; 2024 Manson Chua Motor Parts. All rights reserved.</p>
</footer>

<script>
const BASE_URL = '';

async function cancelRes(id) {
    if (!confirm('Cancel this reservation?')) return;
    try {
        const r = await fetch(`${BASE_URL}/api/reservations.php?action=cancel`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        const d = await r.json();
        if (d.success) location.reload();
        else alert(d.message);
    } catch(e) { alert('Error cancelling reservation'); }
}

async function logout() {
    await fetch(`${BASE_URL}/api/auth.php?action=logout`, { method: 'POST' });
    window.location.href = '/index.php';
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
