<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('provider');
require_csrf();
$id = (int)($_POST['listing_id'] ?? 0);
$result = update_listing($id, (int)$user['id'], $_POST, $_FILES['photo'] ?? null);
if (!$result['ok']) {
    flash('error', implode(' ', $result['errors']));
    redirect('provider/edit-listing.php?id=' . $id);
}
if (!empty($result['pending_review'])) {
    flash('success', 'Change request sent to admin. Your live listing stays unchanged until an admin approves the update.');
} else {
    flash('success', 'Draft listing updated.');
}
redirect('provider/listings.php');
