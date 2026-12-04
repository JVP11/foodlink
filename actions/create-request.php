<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('receiver');
require_csrf();
$org = user_organization((int)$user['id']);
$listingId = (int)($_POST['listing_id'] ?? 0);
$portions = (int)($_POST['portions'] ?? 0);
$notes = str_clean($_POST['notes'] ?? '', 500);
$paymentMethod = str_clean($_POST['payment_method'] ?? 'cash_on_collection', 40);
$fulfillmentMode = str_clean($_POST['fulfillment_mode'] ?? 'direct', 20);

if (empty($_POST['payment_ok'])) {
    flash('error', 'Please tick OK to confirm payment and verification before submitting.');
    redirect('food-details.php?id=' . $listingId);
}

$result = create_food_request(
    (int)$user['id'],
    (int)$org['id'],
    $listingId,
    $portions,
    $notes ?: null,
    $paymentMethod,
    $fulfillmentMode
);
if (!$result['ok']) {
    flash('error', $result['error']);
    redirect('food-details.php?id=' . $listingId);
}

if (($result['fulfillment_mode'] ?? 'direct') === 'bidding') {
    flash(
        'success',
        'Bidding request opened. Providers can place bids; the lowest bid wins and a bill will be generated.'
    );
    redirect('receiver/request-bids.php?id=' . (int) $result['id']);
}

$payLabel = status_label($result['payment_method'] ?? $paymentMethod);
$amount = number_format((float)($result['payment_amount'] ?? 0), 2);
$status = status_label($result['payment_status'] ?? 'pending');
flash(
    'success',
    'Reservation submitted. Payment: ' . $payLabel . ' — ₹' . $amount . ' (' . $status . ').'
);
redirect('receiver/my-requests.php');
