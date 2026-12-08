<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

/**
 * Record an admin or security audit log entry.
 */
function logActivity(?int $adminId, string $action, ?string $entityType = null, ?int $entityId = null, ?string $details = null): void
{
    $pdo = getDB();
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $stmt = $pdo->prepare('INSERT INTO activity_logs (admin_user_id, action, entity_type, entity_id, details, ip_address) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([$adminId, $action, $entityType, $entityId, $details, $ip]);
}

/**
 * Get currently authenticated admin user with role & permissions.
 */
function currentAdmin(): ?array
{
    if (empty($_SESSION['admin_user_id'])) {
        return null;
    }
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $pdo = getDB();
    $stmt = $pdo->prepare('
        SELECT u.*, r.name AS role_name, r.slug AS role_slug, r.permissions AS role_permissions
        FROM admin_users u
        JOIN roles r ON r.id = u.role_id
        WHERE u.id = ? AND u.is_active = 1
    ');
    $stmt->execute([(int)$_SESSION['admin_user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        unset($_SESSION['admin_user_id']);
        return null;
    }
    $user['permissions'] = json_decode((string)$user['role_permissions'], true) ?: [];
    $cached = $user;
    return $cached;
}

function requireAdmin(?string $permission = null): array
{
    $admin = currentAdmin();
    if (!$admin) {
        header('Location: /admin/login');
        exit;
    }
    if ($permission !== null && !hasPermission($admin, $permission)) {
        http_response_code(403);
        echo '<!DOCTYPE html><html><body style="background:#101114;color:#fff;font-family:sans-serif;padding:3rem;"><h1>403 Forbidden</h1><p>You do not have permission to access this section.</p><a href="/admin" style="color:#C8A96B;">Return to Dashboard</a></body></html>';
        exit;
    }
    return $admin;
}

function hasPermission(array $admin, string $permission): bool
{
    $perms = $admin['permissions'] ?? [];
    if (in_array('*', $perms, true)) {
        return true;
    }
    return in_array($permission, $perms, true);
}

/**
 * Attempt admin login with brute-force rate limiting.
 */
function attemptAdminLogin(string $email, string $password, string &$error = ''): bool
{
    $pdo = getDB();
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    // Check failed attempts in the last 15 minutes
    $stmtCheck = $pdo->prepare("
        SELECT COUNT(*) FROM login_attempts
        WHERE ip_address = ? AND success = 0 AND attempted_at >= datetime('now', '-15 minutes')
    ");
    $stmtCheck->execute([$ip]);
    if ((int)$stmtCheck->fetchColumn() >= 8) {
        $error = 'Too many failed login attempts. Please wait 15 minutes.';
        return false;
    }

    $stmt = $pdo->prepare('SELECT * FROM admin_users WHERE email = ? AND is_active = 1');
    $stmt->execute([strtolower(trim($email))]);
    $user = $stmt->fetch();

    $success = $user && password_verify($password, (string)$user['password_hash']);

    $stmtLog = $pdo->prepare('INSERT INTO login_attempts (ip_address, email, success) VALUES (?, ?, ?)');
    $stmtLog->execute([$ip, strtolower(trim($email)), $success ? 1 : 0]);

    if (!$success) {
        $error = 'Invalid email or password.';
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['admin_user_id'] = (int)$user['id'];
    $pdo->prepare("UPDATE admin_users SET last_login_at = datetime('now') WHERE id = ?")->execute([(int)$user['id']]);
    logActivity((int)$user['id'], 'login_success', 'admin_user', (int)$user['id'], 'Admin logged in');
    return true;
}

function logoutAdmin(): void
{
    if (!empty($_SESSION['admin_user_id'])) {
        logActivity((int)$_SESSION['admin_user_id'], 'logout', 'admin_user', (int)$_SESSION['admin_user_id'], 'Admin logged out');
    }
    unset($_SESSION['admin_user_id']);
    session_regenerate_id(true);
}
