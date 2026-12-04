<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('provider');
require_csrf();

$org = user_organization((int) $user['id']);
$requestId = (int) ($_POST['request_id'] ?? 0);
$amount = (float) ($_POST['bid_amount'] ?? 0);
$message = str_clean($_POST['message'] ?? '', 500);

$result = place_bid($requestId, (int) $user['id'], (int) ($org['id'] ?? 0), $amount, $message ?: null);
if (!$result['ok']) {
    flash('error', $result['error']);
} else {
    flash('success', 'Bid placed: ' . format_money($amount) . '. Lowest bid will win.');
}
redirect('provider/bidding.php');
