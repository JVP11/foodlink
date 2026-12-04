<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_role('admin');
require_csrf();

$id = (int) ($_POST['enquiry_id'] ?? 0);
$status = str_clean($_POST['status'] ?? '', 30);

if (!$id || !in_array($status, ['new', 'in_progress', 'closed'], true)) {
    flash('error', 'Invalid business enquiry action.');
    redirect('admin/business-enquiries.php');
}

$stmt = db()->prepare('SELECT id FROM business_enquiries WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
if (!$stmt->fetch()) {
    flash('error', 'Enquiry not found.');
    redirect('admin/business-enquiries.php');
}

db()->prepare('UPDATE business_enquiries SET status = ? WHERE id = ?')->execute([$status, $id]);
audit_log('business_enquiry.status', 'business_enquiry', $id, ['status' => $status]);
flash('success', 'Business enquiry marked as ' . status_label($status) . '.');
redirect('admin/business-enquiries.php');
