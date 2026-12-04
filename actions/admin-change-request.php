<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_role('admin');
require_csrf();

$id = (int) ($_POST['request_id'] ?? 0);
$decision = str_clean($_POST['decision'] ?? '', 20);
$notes = str_clean($_POST['admin_notes'] ?? '', 2000);

if (!in_array($decision, ['approve', 'reject'], true)) {
    flash('error', 'Invalid decision.');
    redirect('admin/change-requests.php');
}

$result = $decision === 'approve'
    ? approve_change_request($id, (int) $admin['id'], $notes ?: null)
    : reject_change_request($id, (int) $admin['id'], $notes ?: null);

if (!$result['ok']) {
    flash('error', $result['error'] ?? 'Unable to process request.');
} else {
    flash('success', $decision === 'approve'
        ? 'Request approved. Changes have been applied and the user was notified.'
        : 'Request rejected. The user was notified with your note.');
}
redirect('admin/change-requests.php');
