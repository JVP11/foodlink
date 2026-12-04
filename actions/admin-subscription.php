<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_role('admin');
require_csrf();

$id = (int) ($_POST['subscription_id'] ?? 0);
$decision = str_clean($_POST['decision'] ?? '', 30);

$map = [
    'approve' => 'active',
    'cancel' => 'cancelled',
    'expire' => 'expired',
    'enquiry' => 'enquiry',
];

if (!$id || !isset($map[$decision])) {
    flash('error', 'Invalid subscription action.');
    redirect('admin/subscriptions.php');
}

$stmt = db()->prepare('SELECT * FROM business_subscriptions WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$sub = $stmt->fetch();
if (!$sub) {
    flash('error', 'Subscription record not found.');
    redirect('admin/subscriptions.php');
}

$newStatus = $map[$decision];
if ($newStatus === 'active') {
    db()->prepare(
        'UPDATE business_subscriptions
         SET status = ?, started_at = COALESCE(started_at, NOW()), ends_at = DATE_ADD(NOW(), INTERVAL 30 DAY), notes = CONCAT(COALESCE(notes, \'\'), ?)
         WHERE id = ?'
    )->execute([$newStatus, "\nApproved by admin.", $id]);
} else {
    db()->prepare('UPDATE business_subscriptions SET status = ? WHERE id = ?')->execute([$newStatus, $id]);
}

audit_log('subscription.' . $decision, 'business_subscription', $id, ['status' => $newStatus]);
flash('success', 'Subscription marked as ' . status_label($newStatus) . '.');
redirect('admin/subscriptions.php');
