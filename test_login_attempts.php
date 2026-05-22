<?php
require_once 'config/db.php';

echo "<h2>Login Attempts Diagnostic</h2>";

// Check if table exists
$tables = $pdo->query("SHOW TABLES LIKE 'login_attempts'")->fetchAll();
if (empty($tables)) {
    echo "<p style='color:red'>❌ login_attempts table NOT FOUND!</p>";
    echo "<p>Run setup-database.php or refresh any page to auto-create tables.</p>";
} else {
    echo "<p style='color:green'>✅ login_attempts table exists</p>";
    
    // Show current attempts
    $attempts = $pdo->query("SELECT * FROM login_attempts ORDER BY attempted_at DESC LIMIT 10")->fetchAll();
    echo "<h3>Recent Login Attempts:</h3>";
    if (empty($attempts)) {
        echo "<p>No attempts recorded yet.</p>";
    } else {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Email</th><th>IP</th><th>Success</th><th>Time</th></tr>";
        foreach ($attempts as $a) {
            $success = $a['success'] ? 'Yes' : 'No';
            echo "<tr><td>{$a['email']}</td><td>{$a['ip_address']}</td><td>{$success}</td><td>{$a['attempted_at']}</td></tr>";
        }
        echo "</table>";
    }
}

// Check constants
echo "<h3>Settings:</h3>";
echo "<p>LOGIN_MAX_ATTEMPTS: " . LOGIN_MAX_ATTEMPTS . "</p>";
echo "<p>LOGIN_LOCKOUT_SECONDS: " . LOGIN_LOCKOUT_SECONDS . "</p>";

// Test the functions
$testEmail = 'test@example.com';
$testIp = '127.0.0.1';

echo "<h3>Test Functions:</h3>";
echo "<p>isLoginBlocked('$testEmail', '$testIp'): " . (isLoginBlocked($testEmail, $testIp) ? 'YES (blocked)' : 'NO (not blocked)') . "</p>";

// Record a test failed attempt
echo "<p>Recording test failed attempt...</p>";
recordLoginAttempt($testEmail, 'customer', false, 'test_attempt');
echo "<p style='color:green'>Test attempt recorded. Refresh this page to see it in the table above.</p>";

echo "<p><a href='test_login_attempts.php'>Refresh page</a></p>";
echo "<p><a href='pages/public/login.php'>Go to login page</a></p>";
