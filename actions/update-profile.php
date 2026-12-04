<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();
require_csrf();
$org = user_organization((int)$user['id']);
if (!$org) { flash('error', 'Organization not found.'); redirect(dashboard_for_role($user['role'])); }

$name = str_clean($_POST['name'] ?? '', 160);
$contact = str_clean($_POST['contact_person'] ?? '', 120);
$phone = str_clean($_POST['contact_phone'] ?? '', 30);
$address = str_clean($_POST['address_line'] ?? '', 255);
$town = str_clean($_POST['town'] ?? '', 100);
$district = str_clean($_POST['district'] ?? '', 100);
$state = str_clean($_POST['state'] ?? '', 100);
$reg = str_clean($_POST['registration_details'] ?? '', 255);
$fullName = str_clean($_POST['full_name'] ?? '', 120);
$requestMessage = str_clean($_POST['request_message'] ?? '', 500);

if ($name === '' || $contact === '' || $town === '') {
    flash('error', 'Please complete required profile fields.');
    redirect($user['role'] . '/profile.php');
}

$payload = [
    'full_name' => $fullName ?: $user['full_name'],
    'name' => $name,
    'contact_person' => $contact,
    'contact_phone' => $phone,
    'address_line' => $address,
    'town' => $town,
    'district' => $district,
    'state' => $state,
    'registration_details' => $reg,
];

$previous = [
    'full_name' => $user['full_name'],
    'name' => $org['name'],
    'contact_person' => $org['contact_person'],
    'contact_phone' => $org['contact_phone'],
    'address_line' => $org['address_line'],
    'town' => $org['town'],
    'district' => $org['district'],
    'state' => $org['state'],
    'registration_details' => $org['registration_details'],
];

// Admin can update directly; users must request approval.
if ($user['role'] === 'admin') {
    apply_profile_payload((int)$user['id'], (int)$org['id'], $payload);
    audit_log('profile.update', 'organization', (int)$org['id']);
    record_data_entry('profile_admin_update', 'Admin updated profile', 'organization', (int)$org['id'], (int)$user['id']);
    flash('success', 'Profile updated.');
    redirect($user['role'] . '/profile.php');
}

$req = submit_change_request(
    'profile_update',
    'organization',
    (int)$org['id'],
    (int)$user['id'],
    (int)$org['id'],
    $payload,
    $previous,
    $requestMessage ?: null
);

if (!$req['ok']) {
    flash('error', 'Could not submit profile change request.');
    redirect($user['role'] . '/profile.php');
}

flash('success', 'Profile change request sent to admin. Your current profile stays unchanged until approved.');
redirect($user['role'] . '/profile.php');
