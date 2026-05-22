<?php
// Test file para malaman kung ano ang problema sa auth
require_once 'config/db.php';

echo "<h2>Auth Debug Test</h2>";

echo "<h3>Session Data:</h3><pre>";
print_r($_SESSION);
echo "</pre>";

echo "<h3>isLoggedIn():</h3>";
var_dump(isLoggedIn());

echo "<h3>checkSession():</h3>";
var_dump(checkSession());

echo "<h3>user_type:</h3>";
echo isset($_SESSION['user_type']) ? $_SESSION['user_type'] : 'NOT SET';

echo "<h3>Test Redirect:</h3>";
if (!checkSession() || $_SESSION['user_type'] !== 'admin') {
    echo "<p style='color:red'>❌ NOT AUTHENTICATED - Should redirect</p>";
    echo "<p>redirectToAdminLogin() will go to: /pages/public/admin-login.php</p>";
    // Don't actually redirect for testing
} else {
    echo "<p style='color:green'>✅ Authenticated as admin</p>";
}

echo "<hr><p><a href='pages/public/admin-login.php'>Go to Admin Login</a></p>";
echo "<p><a href='pages/admin/dashboard.php'>Test Dashboard</a></p>";
