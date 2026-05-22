<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
startSecureSession();

requireAuth(['admin', 'manager']);

$method = requestMethod();
if ($method !== 'GET') {
    fail('Method not allowed', 405);
}

try {
    $range = query('range', 'daily');

    if ($range === 'monthly') {
        $salesSql = "SELECT DATE_FORMAT(sale_date, '%Y-%m') period, SUM(net_amount) revenue, COUNT(*) sales_count FROM sales GROUP BY DATE_FORMAT(sale_date, '%Y-%m') ORDER BY period DESC LIMIT 12";
    } elseif ($range === 'weekly') {
        $salesSql = "SELECT YEARWEEK(sale_date, 1) period, SUM(net_amount) revenue, COUNT(*) sales_count FROM sales GROUP BY YEARWEEK(sale_date,1) ORDER BY period DESC LIMIT 12";
    } else {
        $salesSql = "SELECT DATE(sale_date) period, SUM(net_amount) revenue, COUNT(*) sales_count FROM sales GROUP BY DATE(sale_date) ORDER BY period DESC LIMIT 30";
    }

    $salesTrend = db()->query($salesSql)->fetchAll();

    $bestSelling = db()->query("SELECT p.id, p.name, SUM(si.quantity) qty_sold, SUM(si.subtotal) revenue
                                FROM sale_items si
                                JOIN products p ON p.id=si.product_id
                                GROUP BY p.id
                                ORDER BY qty_sold DESC
                                LIMIT 10")->fetchAll();

    $lowStock = db()->query('SELECT id, sku, name, stock_qty, reorder_level FROM products WHERE stock_qty <= reorder_level ORDER BY stock_qty ASC LIMIT 50')->fetchAll();

    $reservationSummary = db()->query('SELECT status, COUNT(*) total FROM reservations GROUP BY status')->fetchAll();

    ok([
        'sales_trend' => $salesTrend,
        'best_selling' => $bestSelling,
        'low_stock' => $lowStock,
        'reservation_summary' => $reservationSummary,
    ]);
} catch (Throwable $e) {
    fail(APP_DEBUG ? $e->getMessage() : 'Server error', 500);
}
