<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();
require_csrf();
if (!empty($_POST['all'])) {
    mark_all_notifications_read((int)$user['id']);
} else {
    mark_notification_read((int)($_POST['notification_id'] ?? 0), (int)$user['id']);
}
redirect($_POST['redirect'] ?? dashboard_for_role($user['role']));
