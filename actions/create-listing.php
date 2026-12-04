<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('provider');
require_csrf();
$org = user_organization((int)$user['id']);
if (!$org) { flash('error', 'Organization profile missing.'); redirect('provider/profile.php'); }
$result = create_listing((int)$user['id'], (int)$org['id'], $_POST, $_FILES['photo'] ?? null);
if (!$result['ok']) {
    store_old($_POST);
    flash('error', implode(' ', $result['errors']));
    redirect('provider/create-listing.php');
}
clear_old();
if (!empty($result['pending_review'])) {
    flash('success', 'Listing submitted for admin approval. It will appear publicly only after an admin reviews and approves it.');
} else {
    flash('success', 'Draft listing saved. Submit for approval when you are ready to publish.');
}
redirect('provider/listings.php');
