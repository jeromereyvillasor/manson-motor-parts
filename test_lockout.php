<?php
require_once 'config/db.php';

echo "<h2>Login Lockout Diagnostic</h2>";

// 1. Check if login_attempts table exists
echo "<h3>1. Table Check:</h3>";
$tables = $pdo->query("SHOW TABLES LIKE 'login_attempts'")->fetchAll();
if (empty($tables)) {
    echo "<p style='color:red'>❌ login_attempts table does NOT exist!</p>";
    echo "<p>Try: Refresh any page or run setup-database.php</p>";
} else {
    echo "<p style='color:green'>✅ login_attempts table exists</p>";
    
    // 2. Show recent attempts
    echo "<h3>2. Recent Login Attempts:</h3>";
    $attempts = $pdo->query("SELECT * FROM login_attempts ORDER BY attempted_at DESC LIMIT 10")->fetchAll();
    if (empty($attempts)) {
        echo "<p>No attempts recorded yet.</p>";
    } else {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Email</th><th>Role</th><th>IP</th><th>Success</th><th>Time</th></tr>";
        foreach ($attempts as $a) {
            $success = $a['success'] ? '<span style="color:green">Yes</span>' : '<span style="color:red">No</span>';
            echo "<tr><td>{$a['email']}</td><td>{$a['role']}</td><td>{$a['ip_address']}</td><td>{$success}</td><td>{$a['attempted_at']}</td></tr>";
        }
        echo "</table>";
    }
}

// 3. Test functions
echo "<h3>3. Function Tests:</h3>";
$testEmail = 'test@example.com';
$testIp = '127.0.0.1';

echo "<p>Testing with email: $testEmail, IP: $testIp</p>";
echo "<p>isLoginBlocked(): " . (isLoginBlocked($testEmail, $testIp) ? '<span style="color:red">BLOCKED</span>' : '<span style="color:green">NOT BLOCKED</span>') . "</p>";
echo "<p>getLockoutRemainingTime(): " . getLockoutRemainingTime($testEmail, $testIp) . " seconds</p>";

// 4. Test recording
echo "<h3>4. Test Record Attempt:</h3>";
echo "<p>Recording 1 failed attempt...</p>";
recordLoginAttempt($testEmail, 'customer', false, 'test_diagnostic');
echo "<p style='color:green'>✅ Attempt recorded. Refresh this page to see it in the table above.</p>";

// 5. Check constants
echo "<h3>5. Settings:</h3>";
echo "<p>LOGIN_MAX_ATTEMPTS: " . LOGIN_MAX_ATTEMPTS . "</p>";
echo "<p>LOGIN_LOCKOUT_SECONDS: " . LOGIN_LOCKOUT_SECONDS . "</p>";

echo "<hr><p><a href='test_lockout.php'>Refresh to see recorded attempt</a></p>";
echo "<p><a href='pages/public/login.php'>Go to Login</a></p>";
