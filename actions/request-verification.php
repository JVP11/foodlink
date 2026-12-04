<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();
require_csrf();

if (!in_array($user['role'], ['provider', 'receiver'], true)) {
    flash('error', 'Only providers and receivers can request verification.');
    redirect(dashboard_for_role($user['role']));
}

$org = user_organization((int) $user['id']);
if (!$org) {
    flash('error', 'Organization profile not found.');
    redirect($user['role'] . '/profile.php');
}

$status = $org['verification_status'] ?? 'pending';
if ($status === 'verified') {
    flash('info', 'Your organization is already verified.');
    redirect($user['role'] . '/profile.php');
}

$note = str_clean($_POST['verification_note'] ?? '', 500);

db()->prepare(
    "UPDATE organizations
     SET verification_status = 'pending', submitted_at = NOW(), updated_at = NOW()
     WHERE id = ?"
)->execute([(int) $org['id']]);

db()->prepare(
    'INSERT INTO organization_verifications (organization_id, status, submitted_at, notes)
     VALUES (?, \'pending\', NOW(), ?)'
)->execute([(int) $org['id'], $note ?: 'User requested verification from profile.']);

audit_log('org.verify_request', 'organization', (int) $org['id']);
if (function_exists('record_data_entry')) {
    record_data_entry(
        'verification_requested',
        'Verification requested by ' . $user['role'] . ': ' . $org['name'],
        'organization',
        (int) $org['id'],
        (int) $user['id']
    );
}
notify_admins(
    'Verification requested: ' . $org['name'],
    url('admin/verifications.php'),
    'verification_request',
    ($user['role'] === 'provider' ? 'Provider' : 'Receiver') . ' asked for verification.'
);

flash('success', 'Verification request sent to admin. Status is now Pending.');
redirect($user['role'] . '/profile.php');
