<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('provider');
require_csrf();
$id = (int)($_POST['listing_id'] ?? 0);
$message = str_clean($_POST['request_message'] ?? '', 500) ?: null;
$result = withdraw_listing($id, (int)$user['id'], false, $message);
if (!$result['ok']) {
    flash('error', $result['error'] ?? 'Unable to withdraw listing.');
} elseif (!empty($result['pending_review'])) {
    flash('success', 'Withdraw request sent to admin. The listing stays active until an admin approves the withdrawal.');
} else {
    flash('success', 'Listing withdrawn.');
}
redirect('provider/listings.php');
