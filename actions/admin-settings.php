<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_role('admin');
require_csrf();
$keys = ['service_town','service_district','service_state','moderation_enabled','max_portions_per_request'];
foreach ($keys as $key) {
    if (!isset($_POST[$key])) continue;
    $val = str_clean((string)$_POST[$key], 255);
    $stmt = db()->prepare('INSERT INTO site_settings (setting_key, setting_value, updated_at) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()');
    $stmt->execute([$key, $val]);
}
audit_log('settings.update', 'site_settings', null);
flash('success', 'Settings saved.');
redirect('admin/settings.php');
