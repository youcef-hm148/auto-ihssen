<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

/**
 * Start a hardened PHP session and send security headers.
 */
function initApp(): void
{
    if (!headers_sent()) {
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    }

    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

/**
 * HTML escape helper to prevent XSS.
 */
function e(?string $val): string
{
    return htmlspecialchars((string)$val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Get all business settings as an associative array.
 */
function getSettings(): array
{
    static $cache = null;
    if (is_array($cache)) {
        return $cache;
    }
    $pdo = getDB();
    $rows = $pdo->query('SELECT setting_key, setting_value FROM business_settings')->fetchAll();
    $cache = [];
    foreach ($rows as $row) {
        $cache[$row['setting_key']] = $row['setting_value'];
    }
    return $cache;
}

function getSetting(string $key, string $default = ''): string
{
    $settings = getSettings();
    return $settings[$key] ?? $default;
}

/**
 * Determine active language (en, fr, ar) and persist in session/cookie.
 */
function getCurrentLang(): string
{
    $allowed = ['en', 'fr', 'ar'];
    if (isset($_GET['lang']) && in_array($_GET['lang'], $allowed, true)) {
        $_SESSION['lang'] = $_GET['lang'];
        return $_GET['lang'];
    }
    if (!empty($_SESSION['lang']) && in_array($_SESSION['lang'], $allowed, true)) {
        return $_SESSION['lang'];
    }
    $default = getSetting('default_language', 'fr');
    return in_array($default, $allowed, true) ? $default : 'fr';
}

function isRtl(?string $lang = null): bool
{
    return ($lang ?? getCurrentLang()) === 'ar';
}

/**
 * Translation lookup.
 */
function t(string $key): string
{
    static $dicts = [];
    $lang = getCurrentLang();
    if (!isset($dicts[$lang])) {
        $file = dirname(__DIR__) . "/lang/{$lang}.php";
        $dicts[$lang] = file_exists($file) ? require $file : [];
    }
    return $dicts[$lang][$key] ?? $key;
}

/**
 * Pick localized column from a DB row (e.g., name_en, name_fr, name_ar).
 */
function localized(array $row, string $prefix): string
{
    $lang = getCurrentLang();
    $key = "{$prefix}_{$lang}";
    if (!empty($row[$key])) {
        return (string)$row[$key];
    }
    return (string)($row["{$prefix}_en"] ?? $row["{$prefix}_fr"] ?? '');
}

/**
 * Format currency safely.
 */
function formatPrice(float $amount, ?string $currency = null): string
{
    $curr = $currency ?: getSetting('currency', 'DZD');
    return number_format($amount, 0, '.', ' ') . ' ' . $curr;
}

/**
 * Generate or verify CSRF token.
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Build URL preserving query params when switching language.
 */
function langSwitchUrl(string $targetLang): string
{
    $uri = strtok($_SERVER['REQUEST_URI'] ?? '/', '?') ?: '/';
    $params = $_GET;
    $params['lang'] = $targetLang;
    return $uri . '?' . http_build_query($params);
}

/**
 * Generate unique booking reference like IH-2026-A8F3.
 */
function generateBookingRef(): string
{
    return 'IH-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

/**
 * Slugify text safely.
 */
function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: ('item-' . bin2hex(random_bytes(3)));
}

/**
 * Validate and store uploaded image securely.
 * Returns relative web path on success or null on failure.
 */
function handleSecureImageUpload(array $file, string &$error = ''): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $error = 'Upload failed or no file selected.';
        return null;
    }

    $maxBytes = 5 * 1024 * 1024; // 5MB
    if (($file['size'] ?? 0) > $maxBytes) {
        $error = 'File exceeds 5MB limit.';
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        $error = 'Invalid image type. Only JPG, PNG, and WEBP are allowed.';
        return null;
    }

    $ext = $allowed[$mime];
    $fileName = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $uploadDir = dirname(__DIR__) . '/assets/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $dest = $uploadDir . '/' . $fileName;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        $error = 'Could not save uploaded file.';
        return null;
    }

    $webPath = '/assets/uploads/' . $fileName;
    $pdo = getDB();
    $stmt = $pdo->prepare('INSERT OR IGNORE INTO media_assets (file_name, file_path, mime_type, file_size) VALUES (?, ?, ?, ?)');
    $stmt->execute([$fileName, $webPath, $mime, (int)$file['size']]);

    return $webPath;
}

/**
 * Simple session-based rate limiter for public forms.
 */
function checkRateLimit(string $bucket, int $maxRequests = 10, int $windowSeconds = 300): bool
{
    $now = time();
    if (!isset($_SESSION['rate_limits'][$bucket])) {
        $_SESSION['rate_limits'][$bucket] = [];
    }
    $_SESSION['rate_limits'][$bucket] = array_values(array_filter(
        $_SESSION['rate_limits'][$bucket],
        static fn(int $ts) => ($now - $ts) < $windowSeconds
    ));
    if (count($_SESSION['rate_limits'][$bucket]) >= $maxRequests) {
        return false;
    }
    $_SESSION['rate_limits'][$bucket][] = $now;
    return true;
}

/**
 * Build WhatsApp URL if configured.
 */
function getWhatsAppUrl(?string $prefilledMessage = null): ?string
{
    $raw = preg_replace('/[^0-9]/', '', getSetting('whatsapp', ''));
    if (empty($raw)) {
        return null;
    }
    $url = 'https://wa.me/' . $raw;
    if ($prefilledMessage) {
        $url .= '?text=' . rawurlencode($prefilledMessage);
    }
    return $url;
}
