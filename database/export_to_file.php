<?php
/**
 * Direct Export to File
 * Run this to export all data to database/data_export.sql
 */

require_once '../config/db.php';

$outputFile = __DIR__ . '/data_export.sql';
$fp = fopen($outputFile, 'w');

fwrite($fp, "-- ============================================\n");
fwrite($fp, "-- Manson Chua Motor Parts - DATA EXPORT\n");
fwrite($fp, "-- Export Date: " . date('Y-m-d H:i:s') . "\n");
fwrite($fp, "-- Source Database: " . DB_NAME . "\n");
fwrite($fp, "-- ============================================\n\n");

// Tables to export
$tables = [
    'categories',
    'products', 
    'users',
    'customers',
    'reservations',
    'reservation_items',
    'pos_transactions',
    'pos_transaction_items',
    'sales',
    'sale_items',
    'invoices',
    'inventory_logs',
    'settings',
    'activity_logs',
    'security_logs'
];

foreach ($tables as $table) {
    // Check if table exists
    $check = $pdo->query("SHOW TABLES LIKE '$table'")->fetch();
    if (!$check) {
        fwrite($fp, "-- Table '$table' does not exist, skipping...\n\n");
        continue;
    }
    
    // Get row count
    $count = $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
    if ($count == 0) {
        fwrite($fp, "-- Table '$table' is empty, skipping...\n\n");
        continue;
    }
    
    fwrite($fp, "-- ============================================\n");
    fwrite($fp, "-- Table: $table ($count rows)\n");
    fwrite($fp, "-- ============================================\n");
    
    // Get column names
    $columns = $pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_COLUMN);
    $colStr = implode('`, `', $columns);
    
    // Fetch all data
    $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($rows as $row) {
        $values = [];
        foreach ($row as $key => $val) {
            if ($val === null) {
                $values[] = 'NULL';
            } elseif (is_numeric($val)) {
                $values[] = $val;
            } else {
                $values[] = "'" . addslashes($val) . "'";
            }
        }
        $valStr = implode(', ', $values);
        fwrite($fp, "INSERT INTO `$table` (`$colStr`) VALUES ($valStr);\n");
    }
    fwrite($fp, "\n");
}

fwrite($fp, "-- ============================================\n");
fwrite($fp, "-- END OF EXPORT\n");
fwrite($fp, "-- ============================================\n");

fclose($fp);

echo "<h1>✅ Data Export Complete!</h1>";
echo "<p>Exported to: <code>$outputFile</code></p>";
echo "<p>File size: " . filesize($outputFile) . " bytes</p>";
echo "<p><a href='data_export.sql' download>📥 Download SQL File</a></p>";
echo "<hr>";
echo "<p>Next: Upload this file to Hostinger and import via phpMyAdmin</p>";
