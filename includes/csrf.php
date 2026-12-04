<?php

function csrf_token(): string
{
    $key = app_config()['security']['csrf_token_key'];
    if (empty($_SESSION[$key])) {
        $_SESSION[$key] = bin2hex(random_bytes(32));
    }
    return $_SESSION[$key];
}

function csrf_field(): string
{
    $token = e(csrf_token());
    return '<input type="hidden" name="_csrf" value="' . $token . '">';
}

function csrf_verify(?string $token): bool
{
    $key = app_config()['security']['csrf_token_key'];
    if (empty($_SESSION[$key]) || $token === null || $token === '') {
        return false;
    }
    return hash_equals($_SESSION[$key], $token);
}

function require_csrf(): void
{
    $token = $_POST['_csrf'] ?? '';
    if (!csrf_verify($token)) {
        flash('error', 'Invalid security token. Please try again.');
        redirect($_SERVER['HTTP_REFERER'] ?? url('index.php'));
    }
}
