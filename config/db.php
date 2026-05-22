<?php
// Load environment variables from .env file
function loadEnv($file) {
    if (!file_exists($file)) return;
    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            if (!isset($_ENV[$key])) {
                $_ENV[$key] = $value;
            }
        }
    }
}

// Load .env file
$envFile = __DIR__ . '/../.env';
loadEnv($envFile);

// Database Configuration from .env (with fallbacks)
define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
define('DB_USER', $_ENV['DB_USER'] ?? 'root');
define('DB_PASS', $_ENV['DB_PASS'] ?? '');
define('DB_NAME', $_ENV['DB_NAME'] ?? 'manson_chua_motor_parts');

try {
    $pdoOptions = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];

    $sslCa = getenv('DB_SSL_CA') ?: '';
    if ($sslCa !== '' && defined('PDO::MYSQL_ATTR_SSL_CA')) {
        $pdoOptions[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
        if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            $pdoOptions[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
    }

    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME,
        DB_USER,
        DB_PASS,
        $pdoOptions
    );
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage());
}

// Session configuration
if (session_status() === PHP_SESSION_NONE) {
    $isSecure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_name('manson_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
define('SESSION_TIMEOUT', 3600); // 1 hour
define('REMEMBER_ME_TIMEOUT', 60 * 60 * 24 * 30); // 30 days
define('LOGIN_MAX_ATTEMPTS', 3);
define('LOGIN_LOCKOUT_SECONDS', 30);

bootstrapSupportObjects($pdo);

// Helper functions
function generateToken() {
    return bin2hex(random_bytes(32));
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

function getClientIp() {
    $keys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    foreach ($keys as $key) {
        if (!empty($_SERVER[$key])) {
            $value = trim((string)$_SERVER[$key]);
            if ($key === 'HTTP_X_FORWARDED_FOR') {
                $parts = explode(',', $value);
                return trim($parts[0]);
            }
            return $value;
        }
    }
    return '0.0.0.0';
}

function bootstrapSupportObjects(PDO $pdo) {
    static $bootstrapped = false;
    if ($bootstrapped) {
        return;
    }

    $execQuiet = function ($sql, $label = '') use ($pdo) {
        try {
            $pdo->exec($sql);
        } catch (Throwable $e) {
            error_log('[db-bootstrap] ' . $label . ': ' . $e->getMessage());
        }
    };

    $columnExists = function ($table, $column) use ($pdo) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $stmt->execute([(string)$table, (string)$column]);
        return (int)$stmt->fetchColumn() > 0;
    };

    $indexExists = function ($table, $index) use ($pdo) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?');
        $stmt->execute([(string)$table, (string)$index]);
        return (int)$stmt->fetchColumn() > 0;
    };

    $execQuiet("CREATE TABLE IF NOT EXISTS login_attempts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(191) NOT NULL,
            role VARCHAR(40) NULL,
            ip_address VARCHAR(64) NOT NULL,
            user_agent VARCHAR(255) NULL,
            success TINYINT(1) NOT NULL DEFAULT 0,
            reason VARCHAR(255) NULL,
            attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_login_attempts_identity (email, ip_address, attempted_at),
            INDEX idx_login_attempts_attempted_at (attempted_at)
        )", 'create login_attempts');

    $execQuiet("CREATE TABLE IF NOT EXISTS security_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            event_type VARCHAR(80) NOT NULL,
            email VARCHAR(191) NULL,
            user_id INT NULL,
            role VARCHAR(40) NULL,
            ip_address VARCHAR(64) NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'info',
            message VARCHAR(255) NULL,
            meta_json TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_security_logs_created (created_at),
            INDEX idx_security_logs_event (event_type)
        )", 'create security_logs');

    $execQuiet("CREATE TABLE IF NOT EXISTS activity_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            action VARCHAR(120) NOT NULL,
            module VARCHAR(60) NOT NULL,
            details TEXT NULL,
            ip_address VARCHAR(64) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_activity_logs_created (created_at),
            INDEX idx_activity_logs_user (user_id)
        )", 'create activity_logs');

    $execQuiet("CREATE TABLE IF NOT EXISTS system_error_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            module VARCHAR(60) NOT NULL,
            level VARCHAR(20) NOT NULL DEFAULT 'error',
            message TEXT NOT NULL,
            context_json LONGTEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_system_error_logs_created (created_at),
            INDEX idx_system_error_logs_module (module)
        )", 'create system_error_logs');

    $execQuiet("CREATE TABLE IF NOT EXISTS notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            type VARCHAR(60) NOT NULL,
            title VARCHAR(180) NOT NULL,
            message TEXT NOT NULL,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_notifications_read (is_read)
        )", 'create notifications');

    if (!$columnExists('products', 'is_active')) {
        $execQuiet('ALTER TABLE products ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1', 'add products.is_active');
    }
    if (!$columnExists('products', 'deleted_at')) {
        $execQuiet('ALTER TABLE products ADD COLUMN deleted_at DATETIME NULL', 'add products.deleted_at');
    }
    if (!$columnExists('products', 'archived_at')) {
        $execQuiet('ALTER TABLE products ADD COLUMN archived_at DATETIME NULL', 'add products.archived_at');
    }
    if (!$columnExists('customers', 'reset_token')) {
        $execQuiet('ALTER TABLE customers ADD COLUMN reset_token VARCHAR(128) NULL', 'add customers.reset_token');
    }
    if (!$columnExists('customers', 'reset_token_expires')) {
        $execQuiet('ALTER TABLE customers ADD COLUMN reset_token_expires DATETIME NULL', 'add customers.reset_token_expires');
    }

    if (!$indexExists('products', 'idx_products_active_category')) {
        $execQuiet('CREATE INDEX idx_products_active_category ON products (is_active, category)', 'index products active/category');
    }
    if (!$indexExists('products', 'idx_products_name_brand')) {
        $execQuiet('CREATE INDEX idx_products_name_brand ON products (name, brand)', 'index products name/brand');
    }
    if (!$indexExists('sales', 'idx_sales_date')) {
        $execQuiet('CREATE INDEX idx_sales_date ON sales (sale_date)', 'index sales date');
    }
    if (!$indexExists('sale_items', 'idx_sale_items_product')) {
        $execQuiet('CREATE INDEX idx_sale_items_product ON sale_items (product_id)', 'index sale_items product');
    }
    if (!$indexExists('reservations', 'idx_reservations_customer_status')) {
        $execQuiet('CREATE INDEX idx_reservations_customer_status ON reservations (customer_id, status)', 'index reservations customer/status');
    }
    if (!$indexExists('notifications', 'idx_notifications_created_type')) {
        $execQuiet('CREATE INDEX idx_notifications_created_type ON notifications (created_at, type)', 'index notifications created/type');
    }

    $execQuiet("CREATE OR REPLACE VIEW vw_sales_daily_summary AS
            SELECT DATE(sale_date) AS sale_day,
                   COUNT(*) AS total_transactions,
                   COALESCE(SUM(net_amount), 0) AS total_sales,
                   COALESCE(AVG(net_amount), 0) AS avg_sale,
                   COALESCE(SUM(discount_amount), 0) AS total_discounts
            FROM sales
            GROUP BY DATE(sale_date)
            ORDER BY sale_day DESC", 'view vw_sales_daily_summary');

    $execQuiet("CREATE OR REPLACE VIEW vw_top_selling_products AS
            SELECT p.id,
                   p.name,
                   p.category,
                   p.price,
                   COALESCE(SUM(si.quantity), 0) AS total_qty_sold,
                   COALESCE(SUM(si.subtotal), 0) AS total_revenue
            FROM products p
            LEFT JOIN sale_items si ON si.product_id = p.id
            WHERE p.is_active = 1
            GROUP BY p.id, p.name, p.category, p.price
            ORDER BY total_qty_sold DESC", 'view vw_top_selling_products');

    $execQuiet("CREATE OR REPLACE VIEW vw_reservation_summary AS
            SELECT r.id,
                   r.status,
                   r.total_amount,
                   r.pickup_date,
                   r.created_at,
                   COALESCE(r.customer_name, CONCAT(c.first_name,' ',c.last_name)) AS customer_name
            FROM reservations r
            LEFT JOIN customers c ON c.id = r.customer_id", 'view vw_reservation_summary');

    $execQuiet("CREATE OR REPLACE VIEW vw_inventory_overview AS
            SELECT p.id,
                   p.name,
                   p.category,
                   p.brand,
                   p.stock,
                   p.is_active,
                   CASE
                       WHEN p.stock = 0 THEN 'out-of-stock'
                       WHEN p.stock <= 10 THEN 'low-stock'
                       ELSE 'in-stock'
                   END AS stock_status
            FROM products p", 'view vw_inventory_overview');

    $execQuiet('DROP PROCEDURE IF EXISTS sp_top_selling_products', 'drop sp_top_selling_products');
    $execQuiet("CREATE PROCEDURE sp_top_selling_products(IN p_limit INT)
            BEGIN
                SELECT p.id,
                       p.name,
                       p.category,
                       COALESCE(SUM(si.quantity), 0) AS total_qty,
                       COALESCE(SUM(si.subtotal), 0) AS total_revenue
                FROM sale_items si
                JOIN products p ON p.id = si.product_id
                GROUP BY p.id, p.name, p.category
                ORDER BY total_qty DESC
                LIMIT p_limit;
            END", 'create sp_top_selling_products');

    $execQuiet('DROP PROCEDURE IF EXISTS sp_sales_summary', 'drop sp_sales_summary');
    $execQuiet("CREATE PROCEDURE sp_sales_summary(IN p_start DATE, IN p_end DATE)
            BEGIN
                SELECT
                    COUNT(*) AS total_transactions,
                    COALESCE(SUM(net_amount), 0) AS total_revenue,
                    COALESCE(SUM(discount_amount), 0) AS total_discounts,
                    COALESCE(AVG(net_amount), 0) AS avg_transaction
                FROM sales
                WHERE DATE(sale_date) BETWEEN p_start AND p_end;
            END", 'create sp_sales_summary');

    $execQuiet('DROP TRIGGER IF EXISTS trg_products_before_soft_delete', 'drop trg_products_before_soft_delete');
    $execQuiet("CREATE TRIGGER trg_products_before_soft_delete
            BEFORE UPDATE ON products
            FOR EACH ROW
            SET NEW.archived_at = IF(OLD.is_active = 1 AND NEW.is_active = 0 AND NEW.archived_at IS NULL, NOW(), NEW.archived_at)", 'create trg_products_before_soft_delete');

    $bootstrapped = true;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_type']);
}

function checkSession() {
    if (!isLoggedIn()) {
        return false;
    }

    if (!isset($_SESSION['last_activity'])) {
        $_SESSION['last_activity'] = time();
        return true;
    }

    $timeout = !empty($_SESSION['remember_me']) ? REMEMBER_ME_TIMEOUT : SESSION_TIMEOUT;
    if ((time() - (int)$_SESSION['last_activity']) > $timeout) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        return false;
    }

    $_SESSION['last_activity'] = time();
    return true;
}

function logSecurityEvent($eventType, $email = null, $status = 'info', $message = '', $meta = []) {
    global $pdo;
    try {
        $stmt = $pdo->prepare('INSERT INTO security_logs (event_type, email, user_id, role, ip_address, status, message, meta_json) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            (string)$eventType,
            $email !== null ? (string)$email : null,
            $_SESSION['user_id'] ?? null,
            $_SESSION['user_type'] ?? null,
            getClientIp(),
            (string)$status,
            $message !== '' ? (string)$message : null,
            !empty($meta) ? json_encode($meta) : null,
        ]);
    } catch (Throwable $e) {
        error_log('[security-log] ' . $e->getMessage());
    }
}

function logActivity($userId, $action, $module, $details = null) {
    global $pdo;
    try {
        $stmt = $pdo->prepare('INSERT INTO activity_logs (user_id, action, module, details, ip_address) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([
            $userId !== null ? (int)$userId : null,
            (string)$action,
            (string)$module,
            $details !== null ? (string)$details : null,
            getClientIp(),
        ]);
    } catch (Throwable $e) {
        error_log('[activity-log] ' . $e->getMessage());
    }
}

function logSystemError($module, $message, $context = []) {
    global $pdo;
    try {
        $stmt = $pdo->prepare('INSERT INTO system_error_logs (module, level, message, context_json) VALUES (?, ?, ?, ?)');
        $stmt->execute([
            (string)$module,
            'error',
            (string)$message,
            !empty($context) ? json_encode($context) : null,
        ]);
    } catch (Throwable $e) {
        error_log('[system-error-log] ' . $e->getMessage());
    }
}

function createNotification($type, $title, $message, $userId = null) {
    global $pdo;
    try {
        $stmt = $pdo->prepare('INSERT INTO notifications (user_id, type, title, message, is_read) VALUES (?, ?, ?, ?, 0)');
        $stmt->execute([
            $userId !== null ? (int)$userId : null,
            (string)$type,
            (string)$title,
            (string)$message,
        ]);
    } catch (Throwable $e) {
        error_log('[notification] ' . $e->getMessage());
    }
}

function isLoginBlocked($email, $ipAddress) {
    global $pdo;
    $windowSeconds = (int)LOGIN_LOCKOUT_SECONDS;
    // Count ANY failed attempts from this IP (regardless of email)
    $sql = 'SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND success = 0 AND attempted_at >= DATE_SUB(NOW(), INTERVAL ' . $windowSeconds . ' SECOND)';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([(string)$ipAddress]);
    return (int)$stmt->fetchColumn() >= LOGIN_MAX_ATTEMPTS;
}

function getLockoutRemainingTime($email, $ipAddress) {
    global $pdo;
    $windowSeconds = (int)LOGIN_LOCKOUT_SECONDS;
    // Get last failed attempt from this IP (any email)
    $sql = 'SELECT MAX(attempted_at) as last_attempt FROM login_attempts WHERE ip_address = ? AND success = 0 AND attempted_at >= DATE_SUB(NOW(), INTERVAL ' . $windowSeconds . ' SECOND)';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([(string)$ipAddress]);
    $lastAttempt = $stmt->fetchColumn();
    if (!$lastAttempt) return 0;
    // Use MySQL's time to avoid timezone issues
    $nowUnix = (int)$pdo->query('SELECT UNIX_TIMESTAMP(NOW())')->fetchColumn();
    $lastUnix = (int)$pdo->query("SELECT UNIX_TIMESTAMP('" . $lastAttempt . "')")->fetchColumn();
    $expiresAt = $lastUnix + LOGIN_LOCKOUT_SECONDS;
    $remaining = $expiresAt - $nowUnix;
    return max(0, $remaining);
}

function clearLoginAttempts($email, $ipAddress) {
    global $pdo;
    // Clear all attempts from this IP (any email)
    $stmt = $pdo->prepare('DELETE FROM login_attempts WHERE ip_address = ?');
    $stmt->execute([(string)$ipAddress]);
}

function recordLoginAttempt($email, $role, $success, $reason = null) {
    global $pdo;
    $stmt = $pdo->prepare('INSERT INTO login_attempts (email, role, ip_address, user_agent, success, reason) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([
        (string)$email,
        $role !== null ? (string)$role : null,
        getClientIp(),
        isset($_SERVER['HTTP_USER_AGENT']) ? substr((string)$_SERVER['HTTP_USER_AGENT'], 0, 255) : null,
        $success ? 1 : 0,
        $reason !== null ? (string)$reason : null,
    ]);
}

function redirectToLogin() {
    header('Location: /pages/public/login.php');
    exit();
}

function redirectToAdminLogin() {
    header('Location: /pages/public/admin-login.php');
    exit();
}

function sendJSON($data, $statusCode = 200) {
    header('Content-Type: application/json');
    http_response_code($statusCode);
    echo json_encode($data);
    exit();
}
?>
