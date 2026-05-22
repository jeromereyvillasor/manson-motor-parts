<?php
/**
 * Hostinger Deployment Script
 * Run this after uploading files to Hostinger to setup database
 */

// Hostinger Database Credentials - UPDATE THESE
$dbHost = 'localhost';
$dbUser = 'your_hostinger_db_user';      // TODO: Change to your Hostinger DB user
$dbPass = 'your_hostinger_db_password';  // TODO: Change to your Hostinger DB password
$dbName = 'your_hostinger_db_name';      // TODO: Change to your Hostinger DB name

echo "<h1>🚀 Hostinger Deployment Setup</h1>";

// Test connection
try {
    $pdo = new PDO("mysql:host=$dbHost;charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    echo "<p style='color:green'>✅ Database connection successful!</p>";
} catch (PDOException $e) {
    echo "<p style='color:red'>❌ Connection failed: " . $e->getMessage() . "</p>";
    echo "<p>Please update the database credentials in this file.</p>";
    exit;
}

// Create database
$pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `$dbName`");
echo "<p style='color:green'>✅ Database '$dbName' ready</p>";

// Read and execute schema
$schemaFile = __DIR__ . '/database/complete_schema.sql';
if (!file_exists($schemaFile)) {
    echo "<p style='color:red'>❌ Schema file not found: $schemaFile</p>";
    exit;
}

$schema = file_get_contents($schemaFile);
$statements = array_filter(array_map('trim', explode(';', $schema)));

$success = 0;
$failed = 0;

foreach ($statements as $sql) {
    if (empty($sql)) continue;
    try {
        $pdo->exec($sql . ';');
        $success++;
    } catch (PDOException $e) {
        $failed++;
        echo "<p style='color:orange'>⚠️ Warning: " . $e->getMessage() . "</p>";
    }
}

echo "<p>Schema execution: $success successful, $failed failed</p>";

// Check for data export file
$dataFile = __DIR__ . '/database/data_export.sql';
if (file_exists($dataFile)) {
    echo "<h2>Importing Data</h2>";
    $data = file_get_contents($dataFile);
    $lines = array_filter(array_map('trim', explode("\n", $data)));
    
    $imported = 0;
    foreach ($lines as $line) {
        if (strpos($line, 'INSERT INTO') === 0) {
            try {
                $pdo->exec($line);
                $imported++;
            } catch (PDOException $e) {
                // Skip duplicates
            }
        }
    }
    echo "<p style='color:green'>✅ Imported $imported records</p>";
}

echo "<hr><h2>✅ Deployment Complete!</h2>";
echo "<p>Next steps:</p>";
echo "<ol>";
echo "<li>Update .env file with Hostinger database credentials</li>";
echo "<li>Delete this install file for security</li>";
echo "<li>Test login at: your-domain.com/pages/public/login.php</li>";
echo "</ol>";
echo "<p><b>Default Login:</b> admin@mansonchua.com / admin123</p>";
