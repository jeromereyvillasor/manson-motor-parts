<?php
require_once 'config/db.php';

echo "<h1>✅ Environment Configuration Test</h1>";

echo "<h2>Database Connection (from .env):</h2>";
echo "<table border='1' cellpadding='8'>";
echo "<tr><td><b>DB_HOST</b></td><td>" . DB_HOST . "</td></tr>";
echo "<tr><td><b>DB_USER</b></td><td>" . DB_USER . "</td></tr>";
echo "<tr><td><b>DB_NAME</b></td><td>" . DB_NAME . "</td></tr>";
echo "<tr><td><b>Connection Status</b></td><td>";

try {
    $pdo->query("SELECT 1");
    echo "<span style='color:green'>✅ Connected</span>";
} catch (Exception $e) {
    echo "<span style='color:red'>❌ Failed: " . $e->getMessage() . "</span>";
}

echo "</td></tr>";
echo "</table>";

echo "<h2>Application Settings (from .env):</h2>";
echo "<table border='1' cellpadding='8'>";
echo "<tr><td><b>APP_NAME</b></td><td>" . APP_NAME . "</td></tr>";
echo "<tr><td><b>APP_ENV</b></td><td>" . APP_ENV . "</td></tr>";
echo "<tr><td><b>APP_DEBUG</b></td><td>" . (APP_DEBUG ? 'true' : 'false') . "</td></tr>";
echo "<tr><td><b>APP_TIMEZONE</b></td><td>" . APP_TIMEZONE . "</td></tr>";
echo "<tr><td><b>SESSION_TIMEOUT</b></td><td>" . SESSION_TIMEOUT . " seconds</td></tr>";
echo "</table>";

echo "<hr><p style='color:green;font-size:18px;'><b>✅ .env configuration is working!</b></p>";
echo "<p>Edit <code>.env</code> file to change database or app settings.</p>";
echo "<p><a href='pages/public/login.php'><b>👉 Test Login</b></a></p>";
