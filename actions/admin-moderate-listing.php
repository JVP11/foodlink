<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_role('admin');
require_csrf();
$id = (int)($_POST['listing_id'] ?? 0);
$status = str_clean($_POST['status'] ?? '', 30);
if (!in_array($status, ['available','suspended','withdrawn','pending_review'], true)) {
    flash('error', 'Invalid listing status.');
    redirect('admin/listings.php');
}
db()->prepare('UPDATE food_listings SET status = ?, updated_at = NOW() WHERE id = ?')->execute([$status, $id]);
$listing = listing_by_id($id);
if ($listing) {
    create_notification((int)$listing['provider_user_id'], 'listing_' . $status, 'Listing ' . status_label($status), $listing['title'], url('provider/listings.php'));
}
audit_log('listing.moderate', 'food_listing', $id, ['status' => $status]);
flash('success', 'Listing status updated.');
redirect('admin/listings.php');
