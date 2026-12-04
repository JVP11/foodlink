<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_role('admin');
require_csrf();

$orgId = (int) ($_POST['provider_org_id'] ?? 0);
$st = db()->prepare(
    "SELECT o.id, o.user_id, o.name, u.role, u.status
     FROM organizations o
     JOIN users u ON u.id = o.user_id
     WHERE o.id = ? AND u.role = 'provider'
     LIMIT 1"
);
$st->execute([$orgId]);
$org = $st->fetch();
if (!$org || ($org['status'] ?? '') !== 'active') {
    flash('error', 'Please select a valid active provider.');
    redirect('admin/create-listing.php');
}

$data = $_POST;
$data['_admin_direct'] = '1';
$data['publish'] = !empty($_POST['publish']) ? '1' : '0';

$file = $_FILES['photo'] ?? null;
$stock = str_clean($_POST['stock_photo'] ?? '', 120);
if ((!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) && $stock !== '') {
    $safe = basename($stock);
    $full = __DIR__ . '/../assets/images/food/' . $safe;
    if (is_file($full) && preg_match('/\.(jpe?g|png|webp)$/i', $safe)) {
        // Pretend path for create_listing by injecting after — handled below if create supports photo path
        $data['_stock_photo_path'] = 'assets/images/food/' . $safe;
    }
}

$result = create_listing((int) $org['user_id'], (int) $org['id'], $data, $file);
if (!$result['ok']) {
    store_old($_POST);
    flash('error', implode(' ', $result['errors'] ?? ['Could not create listing.']));
    redirect('admin/create-listing.php');
}

// If stock photo chosen and no upload saved, set photo_path
if (!empty($data['_stock_photo_path']) && !empty($result['id'])) {
    $hasPhoto = db()->prepare('SELECT photo_path FROM food_listings WHERE id = ?');
    $hasPhoto->execute([(int) $result['id']]);
    $current = $hasPhoto->fetchColumn();
    if (!$current) {
        db()->prepare('UPDATE food_listings SET photo_path = ?, updated_at = NOW() WHERE id = ?')
            ->execute([$data['_stock_photo_path'], (int) $result['id']]);
    }
}

clear_old();
audit_log('listing.admin_create', 'food_listing', (int) $result['id'], [
    'provider_org' => $org['name'],
    'by_admin' => (int) $admin['id'],
]);
record_data_entry(
    'listing_admin_create',
    'Admin added listing for ' . $org['name'],
    'food_listing',
    (int) $result['id'],
    (int) $admin['id']
);

flash('success', 'Listing added for ' . $org['name'] . ' and is available now.');
redirect('admin/listings.php');
