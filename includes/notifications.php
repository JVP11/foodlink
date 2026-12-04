<?php

function create_notification(int $userId, string $type, string $title, string $body = '', ?string $link = null): void
{
    try {
        $stmt = db()->prepare(
            'INSERT INTO notifications (user_id, type, title, body, link, is_read, created_at)
             VALUES (?, ?, ?, ?, ?, 0, NOW())'
        );
        $stmt->execute([$userId, $type, $title, $body, $link]);
    } catch (Throwable $e) {
        // non-fatal
    }
}

function notify_admins(string $title, ?string $link = null, string $type = 'admin_alert', string $body = ''): void
{
    try {
        $admins = db()->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active'")->fetchAll();
        foreach ($admins as $admin) {
            create_notification((int) $admin['id'], $type, $title, $body, $link);
        }
    } catch (Throwable $e) {
        // ignore
    }
}

function unread_notification_count(?int $userId = null): int
{
    $userId = $userId ?? (current_user()['id'] ?? null);
    if (!$userId) {
        return 0;
    }
    try {
        $stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
        $stmt->execute([(int) $userId]);
        return (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

function user_notifications(int $userId, int $limit = 20): array
{
    $stmt = db()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?');
    $stmt->bindValue(1, $userId, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function mark_notification_read(int $id, int $userId): void
{
    $stmt = db()->prepare('UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $userId]);
}

function mark_all_notifications_read(int $userId): void
{
    $stmt = db()->prepare('UPDATE notifications SET is_read = 1, read_at = NOW() WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
}
