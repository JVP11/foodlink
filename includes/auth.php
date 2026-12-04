<?php

function start_secure_session(): void
{
    $cfg = app_config()['session'];
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $sessionDir = dirname(__DIR__) . '/storage/sessions';
    if (!is_dir($sessionDir)) {
        @mkdir($sessionDir, 0775, true);
    }
    if (is_dir($sessionDir) && is_writable($sessionDir)) {
        session_save_path($sessionDir);
    }

    session_name($cfg['name']);
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => (int) $cfg['lifetime'],
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    try {
        $stmt = db()->prepare('SELECT * FROM users WHERE id = ? AND status != \'deleted\' LIMIT 1');
        $stmt->execute([(int) $_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
        if (!$user) {
            unset($_SESSION['user_id']);
        }
        return $user;
    } catch (Throwable $e) {
        return null;
    }
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('error', 'Please log in to continue.');
        redirect('login.php');
    }
    return $user;
}

function require_role(string ...$roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        flash('error', 'You do not have permission to access that page.');
        redirect(dashboard_for_role($user['role']));
    }
    if ($user['status'] === 'suspended') {
        flash('error', 'Your account is suspended. Contact an administrator.');
        redirect('index.php');
    }
    return $user;
}

function dashboard_for_role(string $role): string
{
    return match ($role) {
        'admin' => 'admin/dashboard.php',
        'provider' => 'provider/dashboard.php',
        'receiver' => 'receiver/dashboard.php',
        default => 'index.php',
    };
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_role'] = $user['role'];
    try {
        $stmt = db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?');
        $stmt->execute([(int) $user['id']]);
    } catch (Throwable $e) {
        // ignore
    }
    audit_log('user.login', 'user', (int) $user['id']);
}

function logout_user(): void
{
    $id = current_user()['id'] ?? null;
    if ($id) {
        audit_log('user.logout', 'user', (int) $id);
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function user_organization(?int $userId = null): ?array
{
    $userId = $userId ?? (current_user()['id'] ?? null);
    if (!$userId) {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM organizations WHERE user_id = ? LIMIT 1');
    $stmt->execute([(int) $userId]);
    $org = $stmt->fetch();
    return $org ?: null;
}

function register_user(array $data): array
{
    $errors = validate_required($data, [
        'full_name' => 'Full name',
        'email' => 'Email',
        'password' => 'Password',
        'role' => 'Account type',
    ]);

    $email = strtolower(str_clean($data['email'] ?? '', 190));
    $fullName = str_clean($data['full_name'] ?? '', 120);
    $role = str_clean($data['role'] ?? '', 20);
    $password = (string) ($data['password'] ?? '');
    $confirm = (string) ($data['password_confirm'] ?? '');
    $phone = str_clean($data['phone'] ?? '', 30);

    if (!in_array($role, ['provider', 'receiver'], true)) {
        $errors['role'] = 'Please choose a valid account type.';
    }
    if (!is_valid_email($email)) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors['password_confirm'] = 'Passwords do not match.';
    }
    if ($phone !== '' && !validate_phone($phone)) {
        $errors['phone'] = 'Enter a valid phone number.';
    }

    if ($errors) {
        return ['ok' => false, 'errors' => $errors];
    }

    $check = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $check->execute([$email]);
    if ($check->fetch()) {
        return ['ok' => false, 'errors' => ['email' => 'An account with this email already exists.']];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO users (full_name, email, phone, password_hash, role, status, email_verified, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, \'active\', 0, NOW(), NOW())'
        );
        $stmt->execute([$fullName, $email, $phone ?: null, $hash, $role]);
        $userId = (int) $pdo->lastInsertId();

        $orgName = str_clean($data['organization_name'] ?? $fullName, 160);
        $orgType = $role === 'provider'
            ? str_clean($data['organization_type'] ?? 'restaurant', 40)
            : str_clean($data['organization_type'] ?? 'ngo', 40);

        $stmt = $pdo->prepare(
            'INSERT INTO organizations
            (user_id, name, org_type, contact_person, business_email, contact_phone, address_line, town, district, state, verification_status, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'pending\', NOW(), NOW())'
        );
        $area = app_config()['service_area'];
        $stmt->execute([
            $userId,
            $orgName,
            $orgType,
            $fullName,
            $email,
            $phone ?: null,
            str_clean($data['address_line'] ?? '', 255) ?: null,
            str_clean($data['town'] ?? $area['default_town'], 100),
            str_clean($data['district'] ?? $area['default_district'], 100),
            str_clean($data['state'] ?? $area['default_state'], 100),
        ]);
        $orgId = (int) $pdo->lastInsertId();

        $stmt = $pdo->prepare(
            'INSERT INTO organization_verifications (organization_id, status, submitted_at, notes)
             VALUES (?, \'pending\', NOW(), ?)'
        );
        $stmt->execute([$orgId, 'Initial registration verification request.']);

        $pdo->commit();
        audit_log('user.register', 'user', $userId, ['role' => $role]);
        notify_admins('New ' . $role . ' registration: ' . $orgName, url('admin/verifications.php'));

        return ['ok' => true, 'user_id' => $userId];
    } catch (Throwable $e) {
        $pdo->rollBack();
        return ['ok' => false, 'errors' => ['form' => 'Registration failed. Please try again.']];
    }
}

function attempt_login(string $email, string $password): array
{
    $cfg = app_config()['security'];
    if (rate_limit_hit('login_' . strtolower($email), (int) $cfg['login_max_attempts'], (int) $cfg['login_window_seconds'])) {
        return ['ok' => false, 'error' => 'Too many login attempts. Please wait and try again.'];
    }

    $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([strtolower(trim($email))]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['ok' => false, 'error' => 'Invalid email or password.'];
    }
    if ($user['status'] === 'suspended') {
        return ['ok' => false, 'error' => 'This account has been suspended.'];
    }
    if ($user['status'] === 'deleted') {
        return ['ok' => false, 'error' => 'Invalid email or password.'];
    }

    login_user($user);
    return ['ok' => true, 'user' => $user];
}
