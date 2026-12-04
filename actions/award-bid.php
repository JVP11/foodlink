<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();
require_csrf();

if (!in_array($user['role'], ['receiver', 'admin'], true)) {
    flash('error', 'Only receiver or admin can award the lowest bid.');
    redirect(dashboard_for_role($user['role']));
}

$requestId = (int) ($_POST['request_id'] ?? 0);
$result = award_lowest_bid($requestId, (int) $user['id']);
if (!$result['ok']) {
    flash('error', $result['error']);
    redirect($user['role'] === 'admin' ? 'admin/bids.php' : 'receiver/request-bids.php?id=' . $requestId);
}

flash(
    'success',
    'Lowest bid awarded at ' . format_money($result['amount']) . '. Bill ' . $result['bill_number'] . ' generated.'
);
redirect('bill.php?id=' . (int) $result['bill_id']);
