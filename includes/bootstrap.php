<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/listings.php';
require_once __DIR__ . '/change_requests.php';
require_once __DIR__ . '/reservations.php';
require_once __DIR__ . '/bidding.php';
require_once __DIR__ . '/directory.php';

$config = app_config();
date_default_timezone_set($config['timezone'] ?? 'Asia/Kolkata');

if (($config['environment'] ?? 'local') === 'production') {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

start_secure_session();

if (db_available()) {
    expire_stale_listings();
}
