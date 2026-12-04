<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();
require_csrf();
$id = (int)($_POST['request_id'] ?? 0);
$method = str_clean($_POST['method'] ?? 'receiver_pickup', 40);
$result = update_request_status($id, 'collected', (int)$user['id'], 'Collection via ' . $method);
if (!$result['ok']) {
    flash('error', $result['error']);
} else {
    flash('success', 'Collection confirmed.');
}
redirect($_POST['redirect'] ?? dashboard_for_role($user['role']));
