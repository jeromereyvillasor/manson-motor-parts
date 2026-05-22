<?php
/**
 * Database Data Export Script
 * Run this to export all data from local database for Hostinger deployment
 */

require_once '../config/db.php';

header('Content-Type: text/plain');
header('Content-Disposition: attachment; filename="data_export_' . date('Y-m-d') . '.sql"');

echo "-- ============================================\n";
echo "-- Manson Chua Motor Parts - DATA EXPORT\n";
echo "-- Export Date: " . date('Y-m-d H:i:s') . "\n";
echo "-- Source Database: " . DB_NAME . "\n";
echo "-- ============================================\n\n";

// Tables to export data from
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
    'settings'
];

foreach ($tables as $table) {
    // Check if table exists
    $check = $pdo->query("SHOW TABLES LIKE '$table'")->fetch();
    if (!$check) {
        echo "-- Table '$table' does not exist, skipping...\n\n";
        continue;
    }
    
    // Get row count
    $count = $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
    if ($count == 0) {
        echo "-- Table '$table' is empty, skipping...\n\n";
        continue;
    }
    
    echo "-- ============================================\n";
    echo "-- Table: $table ($count rows)\n";
    echo "-- ============================================\n";
    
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
        echo "INSERT INTO `$table` (`$colStr`) VALUES ($valStr);\n";
    }
    echo "\n";
}

echo "-- ============================================\n";
echo "-- END OF EXPORT\n";
echo "-- ============================================\n";
