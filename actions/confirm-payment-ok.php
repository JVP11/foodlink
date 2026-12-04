<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('receiver');
require_csrf();

$userId = (int) $user['id'];

$stmt = db()->prepare(
    "UPDATE food_requests
     SET payment_status = 'paid', updated_at = NOW()
     WHERE receiver_user_id = ? AND payment_status = 'pending'"
);
$stmt->execute([$userId]);
$n = $stmt->rowCount();

$ids = db()->prepare('SELECT id FROM food_requests WHERE receiver_user_id = ?');
$ids->execute([$userId]);
$requestIds = array_map('intval', $ids->fetchAll(PDO::FETCH_COLUMN));
if ($requestIds) {
    $placeholders = implode(',', array_fill(0, count($requestIds), '?'));
    $pay = db()->prepare(
        "UPDATE payment_records
         SET status = 'paid', paid_at = COALESCE(paid_at, NOW())
         WHERE source_type = 'other' AND status = 'pending' AND source_id IN ($placeholders)"
    );
    $pay->execute($requestIds);
}

if (function_exists('record_data_entry')) {
    record_data_entry(
        'receiver_payment_ok',
        'Receiver confirmed OK for payment/verification (' . $n . ' request/s)',
        'user',
        $userId,
        $userId
    );
}

flash(
    'success',
    $n > 0
        ? 'OK confirmed. Payment marked paid for ' . $n . ' pending request(s).'
        : 'OK confirmed. No pending payments to update (already paid or none yet).'
);
redirect('receiver/my-requests.php');
