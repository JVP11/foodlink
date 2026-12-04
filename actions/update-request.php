<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();
require_csrf();
$id = (int)($_POST['request_id'] ?? 0);
$status = str_clean($_POST['status'] ?? '', 30);
$note = str_clean($_POST['note'] ?? '', 255);
$result = update_request_status($id, $status, (int)$user['id'], $note ?: null);
if (!$result['ok']) {
    flash('error', $result['error']);
} else {
    flash('success', 'Request updated to ' . status_label($status) . '.');
}
$back = $_POST['redirect'] ?? dashboard_for_role($user['role']);
redirect($back);
