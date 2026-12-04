<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect('login.php'); }
require_csrf();
store_old(['email' => $_POST['email'] ?? '']);
$result = attempt_login((string)($_POST['email'] ?? ''), (string)($_POST['password'] ?? ''));
if (!$result['ok']) {
    flash('error', $result['error']);
    redirect('login.php');
}
clear_old();
flash('success', 'Welcome back.');
redirect(dashboard_for_role($result['user']['role']));
