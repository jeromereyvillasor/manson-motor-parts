<?php
/**
 * ONE-TIME BACKFILL SCRIPT
 * Inserts existing sale_items into inventory_logs as 'sale_deduction'
 * preserving the original sale_date as created_at.
 *
 * HOW TO USE:
 *  1. Upload this file to your Hostinger public_html root
 *  2. Open: https://mansonchua.store/backfill_stock_logs.php
 *  3. DELETE this file immediately after running!
 */

require_once __DIR__ . '/config/db.php';

// Simple password protection — change if you like
$secret = $_GET['key'] ?? '';
if ($secret !== 'backfill2025') {
    die('<h2>403 Forbidden</h2><p>Add ?key=backfill2025 to the URL.</p>');
}

// Auto-create inventory_logs if missing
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

// Get all sale_items with their sale_date, skipping ones already logged
$rows = $pdo->query("
    SELECT
        si.id          AS sale_item_id,
        si.product_id,
        si.quantity,
        si.sale_id,
        s.sale_date,
        s.cashier_id
    FROM sale_items si
    JOIN sales s ON s.id = si.sale_id
    WHERE NOT EXISTS (
        SELECT 1 FROM inventory_logs l
        WHERE l.reference_type = 'sale'
          AND l.reference_id   = si.sale_id
          AND l.product_id     = si.product_id
    )
    ORDER BY s.sale_date ASC
")->fetchAll(PDO::FETCH_ASSOC);

if (empty($rows)) {
    echo '<h2 style="font-family:sans-serif;color:green">✅ Nothing to backfill — all sales are already logged.</h2>';
    exit;
}

$inserted = 0;
$errors   = [];

$insert = $pdo->prepare("
    INSERT INTO inventory_logs
        (product_id, action_type, quantity_change, previous_qty, new_qty, reference_type, reference_id, notes, created_by, created_at)
    VALUES
        (?, 'sale_deduction', ?, 0, 0, 'sale', ?, 'Backfilled from old order', ?, ?)
");

foreach ($rows as $r) {
    try {
        $insert->execute([
            (int)$r['product_id'],
            -(int)$r['quantity'],       // negative = stock out
            (int)$r['sale_id'],
            $r['cashier_id'] ? (int)$r['cashier_id'] : null,
            $r['sale_date'],
        ]);
        $inserted++;
    } catch (Exception $e) {
        $errors[] = "sale_item #{$r['sale_item_id']}: " . $e->getMessage();
    }
}

echo '<div style="font-family:sans-serif;padding:2rem">';
echo '<h2 style="color:green">✅ Backfill complete!</h2>';
echo "<p><strong>{$inserted}</strong> sale records inserted into <code>inventory_logs</code>.</p>";

if (!empty($errors)) {
    echo '<h3 style="color:red">Errors (' . count($errors) . '):</h3><ul>';
    foreach ($errors as $err) echo "<li>{$err}</li>";
    echo '</ul>';
}

echo '<br><p style="color:red;font-weight:bold">⚠️ DELETE this file (backfill_stock_logs.php) from Hostinger now!</p>';
echo '</div>';
