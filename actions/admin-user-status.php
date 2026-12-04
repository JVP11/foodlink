<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_role('admin');
require_csrf();

$userId = (int) ($_POST['user_id'] ?? 0);
$status = str_clean($_POST['status'] ?? '', 20);

if (!in_array($status, ['active', 'suspended', 'deleted'], true)) {
    flash('error', 'Invalid user status.');
    redirect('admin/users.php');
}
if ($userId === (int) $admin['id']) {
    flash('error', 'You cannot change your own account status here.');
    redirect('admin/users.php');
}

$stmt = db()->prepare('SELECT id, role, full_name FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$userId]);
$target = $stmt->fetch();
if (!$target) {
    flash('error', 'User not found.');
    redirect('admin/users.php');
}

db()->prepare('UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?')->execute([$status, $userId]);
audit_log('user.status', 'user', $userId, ['status' => $status]);
record_data_entry('user_status_change', 'Admin set user status to ' . $status, 'user', $userId, (int) $admin['id'], null, [
    'status' => $status,
    'name' => $target['full_name'],
]);
flash('success', 'User status updated to ' . status_label($status) . '.');
redirect('admin/users.php');
