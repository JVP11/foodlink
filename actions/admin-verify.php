<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_role('admin');
require_csrf();
$orgId = (int) ($_POST['organization_id'] ?? 0);
$status = str_clean($_POST['status'] ?? '', 20);
$notes = str_clean($_POST['admin_notes'] ?? '', 2000);
if (!in_array($status, ['verified', 'rejected', 'suspended', 'pending'], true)) {
    flash('error', 'Invalid verification status.');
    redirect('admin/verifications.php');
}

db()->prepare(
    'UPDATE organizations SET verification_status = ?, admin_notes = ?, reviewed_at = NOW(), reviewed_by = ?, updated_at = NOW() WHERE id = ?'
)->execute([$status, $notes ?: null, (int) $admin['id'], $orgId]);

db()->prepare(
    'INSERT INTO organization_verifications (organization_id, status, submitted_at, reviewed_at, reviewer_id, notes)
     VALUES (?, ?, NOW(), NOW(), ?, ?)'
)->execute([$orgId, $status, (int) $admin['id'], $notes ?: null]);

$stmt = db()->prepare('SELECT user_id, name FROM organizations WHERE id = ?');
$stmt->execute([$orgId]);
$row = $stmt->fetch();
if ($row) {
    $roleStmt = db()->prepare('SELECT role FROM users WHERE id = ?');
    $roleStmt->execute([(int) $row['user_id']]);
    $role = $roleStmt->fetchColumn() ?: 'receiver';
    $dash = $role === 'provider' ? 'provider/profile.php' : 'receiver/profile.php';
    create_notification(
        (int) $row['user_id'],
        'verification_' . $status,
        'Verification ' . $status,
        (string) $row['name'],
        url($dash)
    );
}
audit_log('org.verify', 'organization', $orgId, ['status' => $status]);
flash('success', 'Organization verification updated.');
redirect('admin/verifications.php');
