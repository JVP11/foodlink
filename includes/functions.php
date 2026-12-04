<?php

function app_config(): array
{
    static $config = null;
    if ($config === null) {
        $path = __DIR__ . '/../config/config.php';
        if (!is_file($path)) {
            $path = __DIR__ . '/../config/config.example.php';
        }
        $config = require $path;
        $config['base_url'] = resolve_base_url($config['base_url'] ?? 'auto');
    }
    return $config;
}

function resolve_base_url(string $configured): string
{
    $configured = trim($configured);
    if ($configured !== '' && strtolower($configured) !== 'auto') {
        return rtrim($configured, '/');
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443')
        || ((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1:8080';

    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
    // When using router.php or nested paths, keep app root.
    foreach (['/admin', '/provider', '/receiver', '/actions', '/setup'] as $segment) {
        if (str_ends_with($dir, $segment)) {
            $dir = substr($dir, 0, -strlen($segment));
        }
    }
    if ($dir === '/' || $dir === '\\' || $dir === '.') {
        $dir = '';
    }

    return rtrim($scheme . '://' . $host . $dir, '/');
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    $base = rtrim(app_config()['base_url'], '/');
    $path = ltrim($path, '/');
    return $path === '' ? $base . '/' : $base . '/' . $path;
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function redirect(string $to): void
{
    if (!preg_match('#^https?://#i', $to)) {
        $to = url(ltrim($to, '/'));
    }
    header('Location: ' . $to);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $flashes;
}

function old(string $key, string $default = ''): string
{
    return e((string) ($_SESSION['_old'][$key] ?? $default));
}

function store_old(array $data): void
{
    unset($data['password'], $data['password_confirm'], $data['_csrf']);
    $_SESSION['_old'] = $data;
}

function clear_old(): void
{
    unset($_SESSION['_old']);
}

function status_label(string $status): string
{
    return ucwords(str_replace('_', ' ', $status));
}

function status_class(string $status): string
{
    return 'status-' . preg_replace('/[^a-z0-9_]/i', '', strtolower($status));
}

function format_datetime(?string $dt): string
{
    if (!$dt) {
        return '—';
    }
    try {
        $d = new DateTimeImmutable($dt);
        return $d->format('d M Y, g:i A');
    } catch (Exception $e) {
        return e($dt);
    }
}

function format_money($amount): string
{
    return '₹' . number_format((float) $amount, 2);
}

function paginate(int $total, int $page, int $perPage = 10): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page = max(1, min($page, $pages));
    $offset = ($page - 1) * $perPage;
    return [
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'pages' => $pages,
        'offset' => $offset,
    ];
}

function render_pagination(array $p, string $baseUrl): string
{
    if ($p['pages'] <= 1) {
        return '';
    }
    $html = '<nav class="pagination" aria-label="Pagination">';
    for ($i = 1; $i <= $p['pages']; $i++) {
        $sep = str_contains($baseUrl, '?') ? '&' : '?';
        $href = e($baseUrl . $sep . 'page=' . $i);
        if ($i === $p['page']) {
            $html .= '<span class="is-active" aria-current="page">' . $i . '</span>';
        } else {
            $html .= '<a href="' . $href . '">' . $i . '</a>';
        }
    }
    $html .= '</nav>';
    return $html;
}

function audit_log(string $action, ?string $entityType = null, ?int $entityId = null, array $meta = []): void
{
    try {
        $stmt = db()->prepare(
            'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, meta_json, ip_address, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            current_user()['id'] ?? null,
            $action,
            $entityType,
            $entityId,
            $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null,
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    } catch (Throwable $e) {
        // Avoid breaking primary flows if audit table is unavailable.
    }
}

function setting(string $key, ?string $default = null): ?string
{
    static $cache = [];
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    try {
        $stmt = db()->prepare('SELECT setting_value FROM site_settings WHERE setting_key = ? LIMIT 1');
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        $cache[$key] = $row ? $row['setting_value'] : $default;
    } catch (Throwable $e) {
        $cache[$key] = $default;
    }
    return $cache[$key];
}

function impact_stats(?string $from = null, ?string $to = null): array
{
    $defaults = [
        'listings' => 0,
        'portions_offered' => 0,
        'portions_requested' => 0,
        'portions_collected' => 0,
        'completed_collections' => 0,
        'providers' => 0,
        'verified_receivers' => 0,
        'cancellation_rate' => 0,
        'success_rate' => 0,
    ];

    if (!db_available()) {
        return $defaults;
    }

    try {
        $whereListing = '1=1';
        $whereRequest = '1=1';
        $paramsL = [];
        $paramsR = [];
        if ($from) {
            $whereListing .= ' AND created_at >= ?';
            $whereRequest .= ' AND created_at >= ?';
            $paramsL[] = $from;
            $paramsR[] = $from;
        }
        if ($to) {
            $whereListing .= ' AND created_at <= ?';
            $whereRequest .= ' AND created_at <= ?';
            $paramsL[] = $to . ' 23:59:59';
            $paramsR[] = $to . ' 23:59:59';
        }

        $stmt = db()->prepare("SELECT COUNT(*) AS c, COALESCE(SUM(available_portions + reserved_portions),0) AS offered FROM food_listings WHERE $whereListing");
        $stmt->execute($paramsL);
        $listing = $stmt->fetch() ?: ['c' => 0, 'offered' => 0];

        $stmt = db()->prepare("SELECT COALESCE(SUM(portions_requested),0) AS requested,
            SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled,
            COUNT(*) AS total_requests
            FROM food_requests WHERE $whereRequest");
        $stmt->execute($paramsR);
        $req = $stmt->fetch() ?: ['requested' => 0, 'cancelled' => 0, 'total_requests' => 0];

        $stmt = db()->prepare("SELECT COUNT(*) AS c, COALESCE(SUM(portions),0) AS portions
            FROM collection_records WHERE status = 'confirmed'" .
            ($from ? ' AND confirmed_at >= ?' : '') .
            ($to ? ' AND confirmed_at <= ?' : ''));
        $paramsC = [];
        if ($from) {
            $paramsC[] = $from;
        }
        if ($to) {
            $paramsC[] = $to . ' 23:59:59';
        }
        $stmt->execute($paramsC);
        $col = $stmt->fetch() ?: ['c' => 0, 'portions' => 0];

        $providers = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'provider' AND status = 'active'")->fetchColumn();
        $receivers = (int) db()->query("SELECT COUNT(*) FROM organizations WHERE org_type IN ('ngo','shelter','orphanage','community_kitchen','charity','individual') AND verification_status = 'verified'")->fetchColumn();

        $totalReq = (int) $req['total_requests'];
        $cancelled = (int) $req['cancelled'];
        $completed = (int) $col['c'];

        return [
            'listings' => (int) $listing['c'],
            'portions_offered' => (int) $listing['offered'],
            'portions_requested' => (int) $req['requested'],
            'portions_collected' => (int) $col['portions'],
            'completed_collections' => $completed,
            'providers' => $providers,
            'verified_receivers' => $receivers,
            'cancellation_rate' => $totalReq > 0 ? round(($cancelled / $totalReq) * 100, 1) : 0,
            'success_rate' => $totalReq > 0 ? round(($completed / $totalReq) * 100, 1) : 0,
        ];
    } catch (Throwable $e) {
        return $defaults;
    }
}

function expire_stale_listings(): void
{
    try {
        db()->exec("UPDATE food_listings
            SET status = 'expired', updated_at = NOW()
            WHERE status IN ('available','fully_reserved')
              AND collection_deadline < NOW()");
    } catch (Throwable $e) {
        // ignore
    }
}

function safe_upload(array $file, string $subdir = 'food'): array
{
    $cfg = app_config()['uploads'];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null];
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Upload failed.'];
    }
    if (($file['size'] ?? 0) > $cfg['max_bytes']) {
        return ['ok' => false, 'error' => 'File exceeds maximum size of 2MB.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!in_array($mime, $cfg['allowed_mimes'], true)) {
        return ['ok' => false, 'error' => 'Only JPEG, PNG, or WebP images are allowed.'];
    }

    $ext = match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        default => null,
    };
    if (!$ext) {
        return ['ok' => false, 'error' => 'Unsupported image type.'];
    }

    $dir = rtrim($cfg['dir'], DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $subdir;
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return ['ok' => false, 'error' => 'Upload directory is not writable.'];
    }

    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    $dest = $dir . DIRECTORY_SEPARATOR . $name;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'error' => 'Could not save uploaded file.'];
    }

    return ['ok' => true, 'path' => $subdir . '/' . $name];
}

function upload_url(?string $relative): ?string
{
    if (!$relative) {
        return null;
    }
    // Demo / curated meal photos are served from public assets (works on shared hosts).
    $base = basename($relative);
    if (str_starts_with($base, 'demo_') || str_starts_with($relative, 'images/food/')) {
        return asset('images/food/' . $base);
    }
    return url('storage/uploads/' . ltrim($relative, '/'));
}

function rate_limit_hit(string $bucket, int $max, int $windowSeconds): bool
{
    $now = time();
    if (!isset($_SESSION['_rate'][$bucket])) {
        $_SESSION['_rate'][$bucket] = [];
    }
    $_SESSION['_rate'][$bucket] = array_values(array_filter(
        $_SESSION['_rate'][$bucket],
        static fn($t) => ($now - (int) $t) < $windowSeconds
    ));
    if (count($_SESSION['_rate'][$bucket]) >= $max) {
        return true;
    }
    $_SESSION['_rate'][$bucket][] = $now;
    return false;
}
