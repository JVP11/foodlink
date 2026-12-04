<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_role('admin');
require_csrf();
$id = (int) ($_POST['listing_id'] ?? 0);
$_POST['_admin_direct'] = '1';
$result = update_listing($id, (int) $admin['id'], $_POST, $_FILES['photo'] ?? null);
if (!$result['ok']) {
    flash('error', implode(' ', $result['errors']));
    redirect('admin/edit-listing.php?id=' . $id);
}
flash('success', 'Listing updated by admin.');
redirect('admin/listings.php');
