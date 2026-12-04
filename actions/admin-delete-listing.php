<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_role('admin');
require_csrf();
$id = (int) ($_POST['listing_id'] ?? 0);
$result = admin_delete_listing($id, (int) $admin['id']);
if (!$result['ok']) {
    flash('error', $result['error'] ?? 'Unable to delete listing.');
} else {
    flash('success', 'Listing withdrawn/deleted by admin.');
}
redirect('admin/listings.php');
