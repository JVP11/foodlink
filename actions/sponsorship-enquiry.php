<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect('partners.php'); }
require_csrf();
if (rate_limit_hit('sponsor_form', 6, 3600)) {
    flash('error', 'Too many enquiries. Please try later.');
    redirect('partners.php');
}
$errors = validate_required($_POST, [
  'organization_name' => 'Organization name',
  'contact_person' => 'Contact person',
  'business_email' => 'Business email',
  'message' => 'Message',
]);
$email = strtolower(str_clean($_POST['business_email'] ?? '', 190));
if (!is_valid_email($email)) { $errors['business_email'] = 'Valid business email required.'; }
if (empty($_POST['consent'])) { $errors['consent'] = 'Consent is required.'; }
if ($errors) {
    flash('error', implode(' ', $errors));
    redirect('partners.php');
}
$orgName = str_clean($_POST['organization_name'], 160);
$contact = str_clean($_POST['contact_person'], 120);
$range = str_clean($_POST['proposed_amount_range'] ?? '', 80) ?: null;
$area = str_clean($_POST['preferred_area'] ?? '', 120) ?: null;
$interests = str_clean($_POST['programme_interests'] ?? '', 1000) ?: null;
$message = str_clean($_POST['message'], 5000);

db()->prepare(
    'INSERT INTO sponsorship_enquiries
     (organization_name, contact_person, business_email, proposed_amount_range, preferred_area, programme_interests, message, consent, status, created_at)
     VALUES (?, ?, ?, ?, ?, ?, ?, 1, \'enquiry\', NOW())'
)->execute([$orgName, $contact, $email, $range, $area, $interests, $message]);

$id = (int) db()->lastInsertId();
audit_log('sponsorship.enquiry', 'sponsorship_enquiry', $id, ['organization' => $orgName]);
if (function_exists('record_data_entry')) {
    record_data_entry(
        'sponsorship_enquiry',
        'Sponsorship enquiry from ' . $orgName,
        'sponsorship_enquiry',
        $id,
        current_user()['id'] ?? null,
        null,
        ['email' => $email, 'range' => $range]
    );
}
notify_admins('New sponsorship enquiry', url('admin/sponsorships.php'), 'sponsorship', $orgName);
flash('success', 'Sponsorship enquiry saved to the database (sponsorship_enquiries). Admin can review it under Sponsorships. This is not counted as revenue.');
redirect('partners.php');
