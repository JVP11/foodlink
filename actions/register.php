<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect('register.php'); }
require_csrf();
if (rate_limit_hit('register_ip', 10, 3600)) {
    flash('error', 'Too many registration attempts. Please try later.');
    redirect('register.php');
}
store_old($_POST);
$result = register_user($_POST);
if (!$result['ok']) {
    $msg = implode(' ', array_values($result['errors']));
    flash('error', $msg);
    redirect('register.php');
}
clear_old();
flash('success', 'Account created. Please log in. Organization verification is pending administrator review.');
redirect('login.php');
