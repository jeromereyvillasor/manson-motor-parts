<?php
header('Content-Type: application/json');
require_once '../config/db.php';

if (!checkSession()) {
    sendJSON(['success' => false, 'message' => 'Login required'], 401);
}

if (!in_array($_SESSION['user_type'], ['admin', 'manager', 'worker'])) {
    sendJSON(['success' => false, 'message' => 'Staff access only'], 403);
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'list';

if ($method === 'GET' && $action === 'list') {
    listNotifications();
}

if ($method === 'POST' && $action === 'mark-read') {
    markNotificationsRead();
}

sendJSON(['success' => false, 'message' => 'Invalid request'], 405);

function listNotifications() {
    global $pdo;

    try {
        $limit = max(1, min(30, (int)($_GET['limit'] ?? 10)));

        $stmt = $pdo->prepare('SELECT id, type, title, message, is_read, created_at
            FROM notifications
            WHERE user_id IS NULL OR user_id = ?
            ORDER BY created_at DESC
            LIMIT ?');
        $stmt->bindValue(1, (int)$_SESSION['user_id'], PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $countStmt = $pdo->prepare('SELECT COUNT(*)
            FROM notifications
            WHERE is_read = 0 AND (user_id IS NULL OR user_id = ?)');
        $countStmt->execute([(int)$_SESSION['user_id']]);
        $unreadCount = (int)$countStmt->fetchColumn();

        sendJSON([
            'success' => true,
            'unread_count' => $unreadCount,
            'data' => $notifications,
        ]);
    } catch (Exception $e) {
        logSystemError('notifications', 'Failed to list notifications', ['error' => $e->getMessage(), 'user_id' => $_SESSION['user_id'] ?? null]);
        sendJSON(['success' => false, 'message' => 'Failed to load notifications'], 500);
    }
}

function markNotificationsRead() {
    global $pdo;

    try {
        $data = json_decode(file_get_contents('php://input'), true) ?: [];
        $notificationId = (int)($data['id'] ?? 0);

        if ($notificationId > 0) {
            $stmt = $pdo->prepare('UPDATE notifications
                SET is_read = 1
                WHERE id = ? AND (user_id IS NULL OR user_id = ?)');
            $stmt->execute([$notificationId, (int)$_SESSION['user_id']]);
        } else {
            $stmt = $pdo->prepare('UPDATE notifications
                SET is_read = 1
                WHERE is_read = 0 AND (user_id IS NULL OR user_id = ?)');
            $stmt->execute([(int)$_SESSION['user_id']]);
        }

        sendJSON(['success' => true]);
    } catch (Exception $e) {
        logSystemError('notifications', 'Failed to mark notifications read', ['error' => $e->getMessage(), 'user_id' => $_SESSION['user_id'] ?? null]);
        sendJSON(['success' => false, 'message' => 'Failed to update notifications'], 500);
    }
}
