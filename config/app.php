<?php
declare(strict_types=1);

// Load .env if not already loaded
if (!function_exists('loadEnv')) {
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
    loadEnv(__DIR__ . '/../.env');
}

// Application Settings from .env
define('APP_NAME', $_ENV['APP_NAME'] ?? 'Manson Chua Motor Parts');
define('APP_ENV', $_ENV['APP_ENV'] ?? 'local');
define('APP_DEBUG', ($_ENV['APP_DEBUG'] ?? 'true') === 'true');
define('APP_TIMEZONE', $_ENV['TIMEZONE'] ?? 'Asia/Manila');

define('SESSION_NAME', $_ENV['SESSION_NAME'] ?? 'manson_session');
define('SESSION_TIMEOUT', (int)($_ENV['SESSION_TIMEOUT'] ?? 7200));

define('CSRF_HEADER', 'HTTP_X_CSRF_TOKEN');
define('UPLOAD_DIR', __DIR__ . '/../uploads/products');

date_default_timezone_set(APP_TIMEZONE);
