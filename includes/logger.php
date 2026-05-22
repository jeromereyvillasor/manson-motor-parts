<?php
declare(strict_types=1);

function logActivity(?int $userId, string $action, string $module, ?string $details = null): void
{
    try {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? ($_SERVER['REMOTE_ADDR'] ?? null);
        if (is_string($ip) && str_contains($ip, ',')) {
            $ip = trim(explode(',', $ip)[0]);
        }

        $stmt = db()->prepare('INSERT INTO activity_logs (user_id, action, module, details, ip_address, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
        $stmt->execute([
            $userId,
            $action,
            $module,
            $details,
            $ip,
        ]);
    } catch (Throwable $e) {
    }
}

function logSystemError(string $module, string $message, array $context = []): void
{
    try {
        $stmt = db()->prepare('INSERT INTO system_error_logs (module, level, message, context_json, created_at) VALUES (?, ?, ?, ?, NOW())');
        $stmt->execute([
            $module,
            'error',
            $message,
            !empty($context) ? json_encode($context) : null,
        ]);
    } catch (Throwable $e) {
    }
}
