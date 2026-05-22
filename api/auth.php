<?php
header('Content-Type: application/json');
require_once '../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$endpoint = basename($path, '.php');

// Route the requests
if ($method === 'POST') {
    $action = $_GET['action'] ?? '';
    $data = json_decode(file_get_contents('php://input'), true);

    if ($action === 'login') {
        handleLogin($data);
    } elseif ($action === 'unified-login') {
        handleUnifiedLogin($data);
    } elseif ($action === 'register') {
        handleRegister($data);
    } elseif ($action === 'logout') {
        handleLogout();
    } elseif ($action === 'admin-login') {
        handleAdminLogin($data);
    } elseif ($action === 'forgot-password-request') {
        handleForgotPasswordRequest($data);
    } elseif ($action === 'reset-password') {
        handleResetPassword($data);
    }
} elseif ($method === 'GET') {
    $action = $_GET['action'] ?? '';

    if ($action === 'check-session') {
        checkUserSession();
    } elseif ($action === 'user-info') {
        getUserInfo();
    } elseif ($action === 'check-lockout') {
        checkLockoutStatus();
    }
}

function handleLogin($data) {
    global $pdo;

    if (!isset($data['email']) || !isset($data['password'])) {
        sendJSON(['success' => false, 'message' => 'Email and password required'], 400);
    }

    $email = $data['email'];
    $password = $data['password'];
    $remember = !empty($data['remember']);
    $ipAddress = getClientIp();

    if (isLoginBlocked($email, $ipAddress)) {
        logSecurityEvent('customer_login_blocked', $email, 'warning', 'Too many failed login attempts', ['ip' => $ipAddress]);
        sendJSON(['success' => false, 'message' => 'Too many login attempts. Please try again later.'], 429);
    }

    try {
        $stmt = $pdo->prepare('SELECT * FROM customers WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && verifyPassword($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_type'] = 'customer';
            $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['last_activity'] = time();
            $_SESSION['remember_me'] = $remember ? 1 : 0;

            if ($remember) {
                $params = session_get_cookie_params();
                setcookie(session_name(), session_id(), [
                    'expires' => time() + REMEMBER_ME_TIMEOUT,
                    'path' => $params['path'] ?? '/',
                    'domain' => $params['domain'] ?? '',
                    'secure' => $params['secure'] ?? false,
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }

            clearLoginAttempts($email, $ipAddress);
            recordLoginAttempt($email, 'customer', true, 'login_success');
            logSecurityEvent('customer_login_success', $email, 'success', 'Customer login successful');
            logActivity((int)$user['id'], 'login', 'auth', 'Customer login success');

            sendJSON([
                'success' => true,
                'message' => 'Login successful',
                'user_type' => 'customer'
            ]);
        } else {
            recordLoginAttempt($email, 'customer', false, 'invalid_credentials');
            logSecurityEvent('customer_login_failed', $email, 'warning', 'Invalid customer credentials', ['ip' => $ipAddress]);
            sendJSON(['success' => false, 'message' => 'Invalid email or password'], 401);
        }
    } catch (Exception $e) {
        logSystemError('auth', 'Customer login failed', ['error' => $e->getMessage(), 'email' => $email]);
        sendJSON(['success' => false, 'message' => 'Login failed'], 500);
    }
}

function handleAdminLogin($data) {
    global $pdo;

    if (!isset($data['email']) || !isset($data['password'])) {
        sendJSON(['success' => false, 'message' => 'Email and password required'], 400);
    }

    $email = $data['email'];
    $password = $data['password'];
    $ipAddress = getClientIp();

    if (isLoginBlocked($email, $ipAddress)) {
        logSecurityEvent('staff_login_blocked', $email, 'warning', 'Too many failed login attempts', ['ip' => $ipAddress]);
        sendJSON(['success' => false, 'message' => 'Too many login attempts. Please try again later.'], 429);
    }

    try {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $role = $user['role'] ?? null;
        if ($user && !in_array($role, ['admin', 'manager', 'worker'], true)) {
            recordLoginAttempt($email, (string)$role, false, 'invalid_staff_role');
            logSecurityEvent('staff_login_failed', $email, 'warning', 'User role is not allowed for staff login', ['role' => $role, 'ip' => $ipAddress]);
            sendJSON(['success' => false, 'message' => 'Account role is not allowed for staff login'], 403);
        }

        if ($user && verifyPassword($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_type'] = $role;
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['last_activity'] = time();

            clearLoginAttempts($email, $ipAddress);
            recordLoginAttempt($email, $role, true, 'login_success');
            logSecurityEvent('staff_login_success', $email, 'success', 'Staff login successful', ['role' => $role]);
            logActivity((int)$user['id'], 'login', 'auth', ucfirst($role) . ' login success');

            sendJSON([
                'success' => true,
                'message' => 'Login successful',
                'user_type' => $role
            ]);
        } else {
            recordLoginAttempt($email, $role, false, 'invalid_credentials');
            logSecurityEvent('staff_login_failed', $email, 'warning', 'Invalid staff credentials', ['role' => $role, 'ip' => $ipAddress]);
            sendJSON(['success' => false, 'message' => 'Invalid credentials'], 401);
        }
    } catch (Exception $e) {
        logSystemError('auth', 'Staff login failed', ['error' => $e->getMessage(), 'email' => $email, 'role' => $role]);
        sendJSON(['success' => false, 'message' => 'Login failed'], 500);
    }
}

function handleUnifiedLogin($data) {
    global $pdo;

    if (!isset($data['email']) || !isset($data['password'])) {
        sendJSON(['success' => false, 'message' => 'Email and password required'], 400);
    }

    $email = $data['email'];
    $password = $data['password'];
    $remember = !empty($data['remember']);
    $ipAddress = getClientIp();

    if (isLoginBlocked($email, $ipAddress)) {
        $remaining = getLockoutRemainingTime($email, $ipAddress);
        logSecurityEvent('unified_login_blocked', $email, 'warning', 'Too many failed login attempts', ['ip' => $ipAddress, 'remaining_seconds' => $remaining]);
        sendJSON(['success' => false, 'message' => 'Too many failed login attempts', 'lockout' => true, 'remaining_seconds' => $remaining], 429);
    }

    try {
        // 1) Check staff/users table first (admin, manager, worker)
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $staff = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($staff && in_array($staff['role'], ['admin', 'manager', 'worker'], true)) {
            if (verifyPassword($password, $staff['password'])) {
                $role = $staff['role'];
                session_regenerate_id(true);
                $_SESSION['user_id'] = $staff['id'];
                $_SESSION['user_type'] = $role;
                $_SESSION['user_name'] = $staff['name'];
                $_SESSION['last_activity'] = time();

                clearLoginAttempts($email, $ipAddress);
                recordLoginAttempt($email, $role, true, 'login_success');
                logSecurityEvent('unified_login_success', $email, 'success', 'Staff login via unified', ['role' => $role]);
                logActivity((int)$staff['id'], 'login', 'auth', ucfirst($role) . ' login success (unified)');

                sendJSON([
                    'success' => true,
                    'message' => 'Login successful',
                    'user_type' => $role
                ]);
                return;
            } else {
                // Wrong password for existing staff
                recordLoginAttempt($email, $staff['role'], false, 'invalid_credentials');
                logSecurityEvent('unified_login_failed', $email, 'warning', 'Invalid staff password', ['role' => $staff['role'], 'ip' => $ipAddress]);
                sendJSON(['success' => false, 'message' => 'Invalid email or password'], 401);
                return;
            }
        }

        // 2) Check customers table
        $stmt = $pdo->prepare('SELECT * FROM customers WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($customer && verifyPassword($password, $customer['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $customer['id'];
            $_SESSION['user_type'] = 'customer';
            $_SESSION['user_name'] = $customer['first_name'] . ' ' . $customer['last_name'];
            $_SESSION['last_activity'] = time();
            $_SESSION['remember_me'] = $remember ? 1 : 0;

            if ($remember) {
                $params = session_get_cookie_params();
                setcookie(session_name(), session_id(), [
                    'expires' => time() + REMEMBER_ME_TIMEOUT,
                    'path' => $params['path'] ?? '/',
                    'domain' => $params['domain'] ?? '',
                    'secure' => $params['secure'] ?? false,
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }

            clearLoginAttempts($email, $ipAddress);
            recordLoginAttempt($email, 'customer', true, 'login_success');
            logSecurityEvent('unified_login_success', $email, 'success', 'Customer login via unified');
            logActivity((int)$customer['id'], 'login', 'auth', 'Customer login success (unified)');

            sendJSON([
                'success' => true,
                'message' => 'Login successful',
                'user_type' => 'customer'
            ]);
            return;
        } elseif ($customer) {
            // Wrong password for existing customer
            recordLoginAttempt($email, 'customer', false, 'invalid_credentials');
            logSecurityEvent('unified_login_failed', $email, 'warning', 'Invalid customer password', ['ip' => $ipAddress]);
            sendJSON(['success' => false, 'message' => 'Invalid email or password'], 401);
            return;
        }

        // 3) No match found
        recordLoginAttempt($email, null, false, 'invalid_credentials');
        logSecurityEvent('unified_login_failed', $email, 'warning', 'Invalid credentials (unified)', ['ip' => $ipAddress]);
        sendJSON(['success' => false, 'message' => 'Invalid email or password'], 401);
    } catch (Exception $e) {
        logSystemError('auth', 'Unified login failed', ['error' => $e->getMessage(), 'email' => $email]);
        sendJSON(['success' => false, 'message' => 'Login failed'], 500);
    }
}

function handleRegister($data) {
    global $pdo;

    $required = ['firstName', 'lastName', 'email', 'password'];
    foreach ($required as $field) {
        if (!isset($data[$field]) || empty($data[$field])) {
            sendJSON(['success' => false, 'message' => $field . ' is required'], 400);
        }
    }

    $email = $data['email'];

    try {
        // Check if email exists
        $stmt = $pdo->prepare('SELECT id FROM customers WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            sendJSON(['success' => false, 'message' => 'Email already registered'], 409);
        }

        // Insert new customer
        $stmt = $pdo->prepare('
            INSERT INTO customers (first_name, last_name, email, password, phone, street, city, province, zipcode, created_at)
            VALUES (?, ?, ?, ?, NULL, NULL, NULL, NULL, NULL, NOW())
        ');

        $hashedPassword = hashPassword($data['password']);
        $stmt->execute([
            $data['firstName'],
            $data['lastName'],
            $email,
            $hashedPassword
        ]);

        $customerId = $pdo->lastInsertId();

        // Auto-login after registration
        $_SESSION['user_id'] = $customerId;
        $_SESSION['user_type'] = 'customer';
        $_SESSION['user_name'] = $data['firstName'] . ' ' . $data['lastName'];
        $_SESSION['last_activity'] = time();
        session_regenerate_id(true);

        clearLoginAttempts($email, getClientIp());
        logSecurityEvent('customer_register_success', $email, 'success', 'Customer registration successful');
        logActivity((int)$customerId, 'register', 'auth', 'Customer account created');

        sendJSON([
            'success' => true,
            'message' => 'Registration successful',
            'user_type' => 'customer'
        ]);
    } catch (Exception $e) {
        logSystemError('auth', 'Customer registration failed', ['error' => $e->getMessage(), 'email' => $email]);
        sendJSON(['success' => false, 'message' => 'Registration failed'], 500);
    }
}

function handleLogout() {
    $userId = $_SESSION['user_id'] ?? null;
    $userType = $_SESSION['user_type'] ?? null;
    $email = null;

    if ($userId && $userType) {
        try {
            global $pdo;
            if ($userType === 'customer') {
                $stmt = $pdo->prepare('SELECT email FROM customers WHERE id = ?');
            } else {
                $stmt = $pdo->prepare('SELECT email FROM users WHERE id = ?');
            }
            $stmt->execute([(int)$userId]);
            $email = $stmt->fetchColumn() ?: null;
        } catch (Throwable $e) {
            logSystemError('auth', 'Failed to resolve email during logout', ['error' => $e->getMessage(), 'user_id' => $userId]);
        }
    }

    if ($userId) {
        logActivity((int)$userId, 'logout', 'auth', 'User logged out');
    }
    logSecurityEvent('logout', $email, 'info', 'User logout');

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    sendJSON(['success' => true, 'message' => 'Logged out successfully']);
}

function checkUserSession() {
    if (checkSession()) {
        sendJSON([
            'success' => true,
            'user_id' => $_SESSION['user_id'],
            'user_type' => $_SESSION['user_type'],
            'user_name' => $_SESSION['user_name']
        ]);
    } else {
        sendJSON(['success' => false, 'message' => 'Not logged in'], 401);
    }
}

function getUserInfo() {
    if (!checkSession()) {
        sendJSON(['success' => false, 'message' => 'Not logged in'], 401);
    }

    global $pdo;
    $userId = $_SESSION['user_id'];
    $userType = $_SESSION['user_type'];

    try {
        if ($userType === 'customer') {
            $stmt = $pdo->prepare('SELECT id, first_name, last_name, email, phone FROM customers WHERE id = ?');
        } else {
            $stmt = $pdo->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
        }

        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            sendJSON(['success' => true, 'data' => $user]);
        } else {
            sendJSON(['success' => false, 'message' => 'User not found'], 404);
        }
    } catch (Exception $e) {
        logSystemError('auth', 'Failed to get user info', ['error' => $e->getMessage(), 'user_id' => $userId, 'user_type' => $userType]);
        sendJSON(['success' => false, 'message' => 'Failed to get user info'], 500);
    }
}

function handleForgotPasswordRequest($data) {
    global $pdo;

    $email = trim((string)($data['email'] ?? ''));
    if ($email === '') {
        sendJSON(['success' => false, 'message' => 'Email is required'], 400);
    }

    try {
        $expiryColumn = getCustomerResetExpiryColumn();
        if ($expiryColumn === null) {
            sendJSON(['success' => false, 'message' => 'Password reset is not available right now'], 500);
        }

        $stmt = $pdo->prepare('SELECT id FROM customers WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);

        $response = [
            'success' => true,
            'message' => 'If the email exists, a password reset link has been generated.'
        ];

        if ($customer) {
            $token = bin2hex(random_bytes(32));

            $update = $pdo->prepare('UPDATE customers SET reset_token = ?, ' . $expiryColumn . ' = DATE_ADD(NOW(), INTERVAL 30 MINUTE) WHERE id = ?');
            $update->execute([$token, (int)$customer['id']]);

            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $response['reset_link'] = 'http://' . $host . '/pages/public/reset-password.php?token=' . urlencode($token);

            logSecurityEvent('password_reset_requested', $email, 'info', 'Password reset token generated');
        }

        sendJSON($response);
    } catch (Exception $e) {
        logSystemError('auth', 'Failed to request password reset', ['error' => $e->getMessage(), 'email' => $email]);
        sendJSON(['success' => false, 'message' => 'Failed to process request'], 500);
    }
}

function handleResetPassword($data) {
    global $pdo;

    $token = trim((string)($data['token'] ?? ''));
    $password = (string)($data['password'] ?? '');
    $confirmPassword = (string)($data['confirm_password'] ?? '');

    if ($token === '' || $password === '' || $confirmPassword === '') {
        sendJSON(['success' => false, 'message' => 'Token and new password are required'], 400);
    }
    if (strlen($password) < 8) {
        sendJSON(['success' => false, 'message' => 'Password must be at least 8 characters'], 422);
    }
    if ($password !== $confirmPassword) {
        sendJSON(['success' => false, 'message' => 'Passwords do not match'], 422);
    }

    try {
        $expiryColumn = getCustomerResetExpiryColumn();
        if ($expiryColumn === null) {
            sendJSON(['success' => false, 'message' => 'Password reset is not available right now'], 500);
        }

        $stmt = $pdo->prepare('SELECT id, email FROM customers WHERE reset_token = ? AND ' . $expiryColumn . ' IS NOT NULL AND ' . $expiryColumn . ' >= NOW() LIMIT 1');
        $stmt->execute([$token]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$customer) {
            sendJSON(['success' => false, 'message' => 'Invalid or expired reset token'], 400);
        }

        $update = $pdo->prepare('UPDATE customers SET password = ?, reset_token = NULL, ' . $expiryColumn . ' = NULL WHERE id = ?');
        $update->execute([hashPassword($password), (int)$customer['id']]);

        clearLoginAttempts((string)$customer['email'], getClientIp());
        logSecurityEvent('password_reset_success', (string)$customer['email'], 'success', 'Customer password reset successful');

        sendJSON(['success' => true, 'message' => 'Password has been reset successfully']);
    } catch (Exception $e) {
        logSystemError('auth', 'Failed to reset password', ['error' => $e->getMessage()]);
        sendJSON(['success' => false, 'message' => 'Failed to reset password'], 500);
    }
}

function getCustomerResetExpiryColumn() {
    global $pdo;

    static $resolved = null;
    static $checked = false;
    if ($checked) {
        return $resolved;
    }

    try {
        $stmt = $pdo->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customers' AND COLUMN_NAME IN ('reset_token_expires','reset_token_expiry')");
        $stmt->execute();
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (in_array('reset_token_expires', $columns, true)) {
            $resolved = 'reset_token_expires';
        } elseif (in_array('reset_token_expiry', $columns, true)) {
            $resolved = 'reset_token_expiry';
        }
    } catch (Exception $e) {
        logSystemError('auth', 'Failed to resolve reset token expiry column', ['error' => $e->getMessage()]);
    }

    $checked = true;
    return $resolved;
}

function checkLockoutStatus() {
    $ipAddress = getClientIp();
    $isBlocked = isLoginBlocked('', $ipAddress);
    $remaining = getLockoutRemainingTime('', $ipAddress);

    sendJSON([
        'success' => true,
        'locked' => $isBlocked,
        'remaining_seconds' => $remaining
    ]);
}
?>
