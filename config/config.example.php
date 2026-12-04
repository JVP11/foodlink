<?php
/**
 * Copy this file to config.php and adjust for your environment.
 * Never commit config.php with production credentials.
 */
return [
    'app_name' => 'FoodLink',
    'tagline' => 'Good Food Should Find Its Way.',
    'base_url' => 'auto',
    'environment' => 'local', // local | production
    'timezone' => 'Asia/Kolkata',

    // XAMPP default: user root, empty password.
    // Shared hosting: use the DB name/user/pass from your host panel.
    'db' => [
        'host' => '127.0.0.1',
        'port' => '3306',
        'name' => 'foodlink',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],

    'session' => [
        'name' => 'foodlink_session',
        'lifetime' => 7200,
    ],

    'uploads' => [
        'max_bytes' => 2 * 1024 * 1024,
        'allowed_mimes' => ['image/jpeg', 'image/png', 'image/webp'],
        'dir' => __DIR__ . '/../storage/uploads',
    ],

    'security' => [
        'login_max_attempts' => 8,
        'login_window_seconds' => 900,
        'csrf_token_key' => '_csrf',
    ],

    'service_area' => [
        'default_town' => 'Kothamangalam',
        'default_district' => 'Ernakulam',
        'default_state' => 'Kerala',
    ],

    'mail' => [
        'enabled' => false,
        'from' => 'noreply@example.com',
    ],
];
