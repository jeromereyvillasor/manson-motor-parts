<?php
require_once 'config/db.php';

echo "<h1>🔍 Database Connection Check</h1>";

echo "<h2>Connection Details:</h2>";
echo "<p><b>Database Name:</b> " . DB_NAME . "</p>";
echo "<p><b>Host:</b> " . DB_HOST . "</p>";
echo "<p><b>User:</b> " . DB_USER . "</p>";

echo "<h2>Tables Found:</h2>";
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
echo "<ul>";
foreach ($tables as $table) {
    $count = $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
    echo "<li>$table - $count rows</li>";
}
echo "</ul>";

echo "<h2>Users Table Data:</h2>";
// Get actual columns first
$cols = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
$colStr = implode(', ', array_slice($cols, 0, 5)); // First 5 columns
$users = $pdo->query("SELECT $colStr FROM users LIMIT 10")->fetchAll();
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>" . implode('</th><th>', array_slice($cols, 0, 5)) . "</th></tr>";
foreach ($users as $u) {
    echo "<tr>";
    foreach (array_slice($cols, 0, 5) as $col) {
        echo "<td>" . ($u[$col] ?? 'NULL') . "</td>";
    }
    echo "</tr>";
}
echo "</table>";

echo "<h2>Products Table Data:</h2>";
$products = $pdo->query("SELECT id, name, category, price, stock FROM products LIMIT 5")->fetchAll();
if (count($products) > 0) {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th></tr>";
    foreach ($products as $p) {
        echo "<tr><td>{$p['id']}</td><td>{$p['name']}</td><td>{$p['category']}</td><td>{$p['price']}</td><td>{$p['stock']}</td></tr>";
    }
    echo "</table>";
} else {
    echo "<p>No products found</p>";
}

echo "<hr><p><b>Total tables:</b> " . count($tables) . "</p>";

// List all databases on this MySQL server
echo "<h2>All Databases on this MySQL Server:</h2>";
$dbs = $pdo->query("SHOW DATABASES")->fetchAll(PDO::FETCH_COLUMN);
echo "<ul>";
foreach ($dbs as $db) {
    if (!in_array($db, ['information_schema', 'mysql', 'performance_schema', 'sys'])) {
        echo "<li>$db</li>";
    }
}
echo "</ul>";

// Current connection info
echo "<h2>Current Connection:</h2>";
echo "<p>Connected to database: <b>" . $pdo->query("SELECT DATABASE()")->fetchColumn() . "</b></p>";

