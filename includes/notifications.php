<?php
// ============================================================
// NganyaHub Kenya - Notifications System
// ============================================================

require_once dirname(__DIR__) . '/config/config.php';

// Send notification to a single user
function notify_user(int $user_id, string $type, string $title, string $message, string $link = '', int $nganya_id = 0): void {
    try {
        $stmt = db()->prepare("INSERT INTO notifications (user_id, type, title, message, link, nganya_id) VALUES (?,?,?,?,?,?)");
        $stmt->execute([$user_id, $type, $title, $message, $link ?: null, $nganya_id ?: null]);
    } catch (PDOException $e) {
        error_log("Notification error: " . $e->getMessage());
    }
}

// Notify all followers of a nganya
function notify_nganya_followers(int $nganya_id, string $type, string $title, string $message, string $link = ''): void {
    try {
        $stmt = db()->prepare("SELECT user_id FROM followers WHERE nganya_id = ?");
        $stmt->execute([$nganya_id]);
        $followers = $stmt->fetchAll();
        $insert = db()->prepare("INSERT INTO notifications (user_id, type, title, message, link, nganya_id) VALUES (?,?,?,?,?,?)");
        foreach ($followers as $f) {
            $insert->execute([$f['user_id'], $type, $title, $message, $link ?: null, $nganya_id]);
        }
    } catch (PDOException $e) {
        error_log("Notify followers error: " . $e->getMessage());
    }
}

// Get unread notification count
function get_unread_count(int $user_id): int {
    $stmt = db()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    return (int) $stmt->fetchColumn();
}

// Get recent notifications
function get_notifications(int $user_id, int $limit = 20): array {
    $stmt = db()->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
    $stmt->execute([$user_id, $limit]);
    return $stmt->fetchAll();
}

// Mark notification as read
function mark_read(int $notif_id, int $user_id): void {
    db()->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?")->execute([$notif_id, $user_id]);
}

// Mark all as read
function mark_all_read(int $user_id): void {
    db()->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$user_id]);
}

// Notification type icons
function notif_icon(string $type): string {
    $icons = [
        'tracking_started' => '📍',
        'tracking_stopped' => '🔴',
        'new_event'        => '🎉',
        'new_news'         => '📰',
        'status_update'    => '🔄',
        'new_photo'        => '📷',
        'new_video'        => '🎬',
        'new_follower'     => '👥',
        'comment'          => '💬',
        'like'             => '❤️',
        'system'           => '⚙️',
    ];
    return $icons[$type] ?? '🔔';
}
