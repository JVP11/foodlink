<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();
require_csrf();
$listingId = (int)($_POST['listing_id'] ?? 0) ?: null;
$requestId = (int)($_POST['request_id'] ?? 0) ?: null;
$desc = str_clean($_POST['description'] ?? '', 5000);
$type = str_clean($_POST['report_type'] ?? 'general', 60);
if ($desc === '') {
    flash('error', 'Please describe the safety concern.');
    redirect($_POST['redirect'] ?? 'index.php');
}
db()->prepare('INSERT INTO safety_reports (listing_id, request_id, reported_by, report_type, description, status, created_at) VALUES (?, ?, ?, ?, ?, \'open\', NOW())')
  ->execute([$listingId, $requestId, (int)$user['id'], $type, $desc]);
if ($listingId) {
    db()->prepare("UPDATE food_listings SET status = 'suspended', updated_at = NOW() WHERE id = ?")->execute([$listingId]);
}
notify_admins('Safety report submitted', url('admin/safety-reports.php'), 'safety_report_update', $desc);
audit_log('safety.report', 'safety_report', (int)db()->lastInsertId());
flash('success', 'Safety report recorded. The listing was suspended pending review if applicable.');
redirect($_POST['redirect'] ?? dashboard_for_role($user['role']));
