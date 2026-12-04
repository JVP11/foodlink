<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect('contact.php'); }
require_csrf();
if (rate_limit_hit('contact_form', 8, 3600)) {
    flash('error', 'Too many messages submitted. Please try later.');
    redirect('contact.php');
}
$errors = validate_required($_POST, [
  'contact_person' => 'Name',
  'email' => 'Email',
  'message' => 'Message',
]);
$email = strtolower(str_clean($_POST['email'] ?? '', 190));
if (!is_valid_email($email)) { $errors['email'] = 'Valid email required.'; }
if ($errors) {
    flash('error', implode(' ', $errors));
    redirect('contact.php');
}
$type = str_clean($_POST['enquiry_type'] ?? 'general', 40);
if (!in_array($type, ['provider','receiver','enterprise','general','pricing'], true)) { $type = 'general'; }
db()->prepare('INSERT INTO business_enquiries (enquiry_type, organization_name, contact_person, email, phone, message, status, created_at) VALUES (?, ?, ?, ?, ?, ?, \'new\', NOW())')
  ->execute([
    $type,
    str_clean($_POST['organization_name'] ?? '', 160) ?: null,
    str_clean($_POST['contact_person'], 120),
    $email,
    str_clean($_POST['phone'] ?? '', 30) ?: null,
    str_clean($_POST['message'], 5000),
  ]);
db()->prepare('INSERT INTO contact_messages (name, email, subject, message, ip_address, created_at) VALUES (?, ?, ?, ?, ?, NOW())')
  ->execute([
    str_clean($_POST['contact_person'], 120),
    $email,
    'Contact / ' . $type,
    str_clean($_POST['message'], 5000),
    $_SERVER['REMOTE_ADDR'] ?? null,
  ]);
notify_admins('New business enquiry (' . $type . ')', url('admin/business-enquiries.php'));
flash('success', 'Message received. An administrator will review it in the dashboard. No email delivery is claimed unless mail is configured.');
redirect('contact.php');
