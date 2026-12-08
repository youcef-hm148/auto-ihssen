<?php
declare(strict_types=1);

function renderAdminSettings(): void
{
    $admin = requireAdmin('settings');
    $pdo = getDB();
    $msg = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? null)) {
        $keys = ['business_name', 'phone', 'whatsapp', 'email', 'address', 'opening_hours', 'maps_url', 'facebook_url', 'instagram_url', 'default_language', 'currency', 'show_demo_vehicles'];
        $stmt = $pdo->prepare('INSERT OR REPLACE INTO business_settings (setting_key, setting_value) VALUES (?, ?)');
        foreach ($keys as $k) {
            if ($k === 'show_demo_vehicles') {
                $val = isset($_POST['show_demo_vehicles']) ? '1' : '0';
            } else {
                $val = trim((string)($_POST[$k] ?? ''));
            }
            $stmt->execute([$k, $val]);
        }
        logActivity((int)$admin['id'], 'settings_updated', 'settings', null, 'Business settings saved');
        $msg = 'Settings saved. Refreshing...';
        header('Refresh: 1; url=/admin/settings');
    }

    $s = getSettings();
    renderAdminHeader('Business Settings', $admin, 'settings');
    ?>
    <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
    <form method="POST" action="/admin/settings" class="card card-body">
        <?= csrfField() ?>
        <div class="grid-2" style="gap:1rem;">
            <div class="form-group"><label class="form-label">Business Name</label><input type="text" name="business_name" value="<?= e($s['business_name'] ?? 'AUTO IHSSEN') ?>" class="form-control"></div>
            <div class="form-group"><label class="form-label">Telephone</label><input type="text" name="phone" value="<?= e($s['phone'] ?? '') ?>" class="form-control" placeholder="+213 ..."></div>
            <div class="form-group"><label class="form-label">WhatsApp Number (Hides button if empty)</label><input type="text" name="whatsapp" value="<?= e($s['whatsapp'] ?? '') ?>" class="form-control" placeholder="2135XXXXXXXX"></div>
            <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" value="<?= e($s['email'] ?? '') ?>" class="form-control"></div>
            <div class="form-group"><label class="form-label">Address</label><input type="text" name="address" value="<?= e($s['address'] ?? '') ?>" class="form-control"></div>
            <div class="form-group"><label class="form-label">Opening Hours</label><input type="text" name="opening_hours" value="<?= e($s['opening_hours'] ?? '') ?>" class="form-control"></div>
            <div class="form-group"><label class="form-label">Google Maps URL</label><input type="url" name="maps_url" value="<?= e($s['maps_url'] ?? '') ?>" class="form-control"></div>
            <div class="form-group"><label class="form-label">Currency</label><input type="text" name="currency" value="<?= e($s['currency'] ?? 'DZD') ?>" class="form-control"></div>
            <div class="form-group"><label class="form-label">Facebook URL</label><input type="url" name="facebook_url" value="<?= e($s['facebook_url'] ?? '') ?>" class="form-control"></div>
            <div class="form-group"><label class="form-label">Instagram URL</label><input type="url" name="instagram_url" value="<?= e($s['instagram_url'] ?? '') ?>" class="form-control"></div>
            <div class="form-group">
                <label class="form-label">Default Language</label>
                <select name="default_language" class="form-control">
                    <option value="fr" <?= ($s['default_language'] ?? 'fr') === 'fr' ? 'selected' : '' ?>>French</option>
                    <option value="en" <?= ($s['default_language'] ?? 'fr') === 'en' ? 'selected' : '' ?>>English</option>
                    <option value="ar" <?= ($s['default_language'] ?? 'fr') === 'ar' ? 'selected' : '' ?>>Arabic</option>
                </select>
            </div>
            <div class="form-group" style="justify-content:center;">
                <label><input type="checkbox" name="show_demo_vehicles" <?= ($s['show_demo_vehicles'] ?? '1') === '1' ? 'checked' : '' ?>> Show DEMO Vehicles on Public Website</label>
            </div>
        </div>
        <button type="submit" class="btn btn-primary" style="margin-top:1.5rem;">Save Settings</button>
    </form>
    <?php
    renderAdminFooter();
}

function renderAdminUsers(): void
{
    $admin = requireAdmin('*');
    $pdo = getDB();
    $msg = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? null)) {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $roleId = (int)($_POST['role_id'] ?? 2);
        if ($name !== '' && $email !== '' && strlen($password) >= 8) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->prepare('INSERT OR IGNORE INTO admin_users (role_id, name, email, password_hash, is_active) VALUES (?, ?, ?, ?, 1)')->execute([$roleId, $name, $email, $hash]);
            logActivity((int)$admin['id'], 'admin_user_created', 'admin_user', null, $email);
            $msg = 'Admin user created.';
        }
    }

    $roles = $pdo->query('SELECT * FROM roles')->fetchAll();
    $users = $pdo->query('SELECT u.*, r.name AS role_name FROM admin_users u JOIN roles r ON r.id = u.role_id ORDER BY u.id ASC')->fetchAll();
    renderAdminHeader('Users & Roles (RBAC)', $admin, 'users');
    ?>
    <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
    <form method="POST" action="/admin/users" class="card card-body" style="margin-bottom:2rem;">
        <?= csrfField() ?>
        <div class="grid-4" style="align-items:end;gap:1rem;">
            <div class="form-group"><label class="form-label">Name</label><input type="text" name="name" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Password (min 8 chars)</label><input type="password" name="password" minlength="8" class="form-control" required></div>
            <div class="form-group">
                <label class="form-label">Role</label>
                <select name="role_id" class="form-control">
                    <?php foreach ($roles as $r): ?><option value="<?= (int)$r['id'] ?>"><?= e($r['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-sm" style="margin-top:1rem;">Create Admin User</button>
    </form>

    <div class="table-wrap">
        <table>
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Last Login</th></tr></thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= e($u['name']) ?></td>
                        <td><?= e($u['email']) ?></td>
                        <td><span class="badge badge-gold"><?= e($u['role_name']) ?></span></td>
                        <td><?= e($u['last_login_at'] ?: 'Never') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
    renderAdminFooter();
}

function renderAdminSecurity(): void
{
    $admin = requireAdmin('*');
    $pdo = getDB();
    $logs = $pdo->query('SELECT l.*, u.email AS admin_email FROM activity_logs l LEFT JOIN admin_users u ON u.id = l.admin_user_id ORDER BY l.created_at DESC LIMIT 50')->fetchAll();
    $attempts = $pdo->query('SELECT * FROM login_attempts ORDER BY attempted_at DESC LIMIT 30')->fetchAll();
    renderAdminHeader('Security & Audit Logs', $admin, 'security');
    ?>
    <h2 style="color:var(--gold);font-size:1.2rem;margin-bottom:1rem;">Admin Activity Logs</h2>
    <div class="table-wrap" style="margin-bottom:2rem;">
        <table>
            <thead><tr><th>Time</th><th>Admin</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
            <tbody>
                <?php foreach ($logs as $l): ?>
                    <tr><td><?= e($l['created_at']) ?></td><td><?= e($l['admin_email'] ?? 'System') ?></td><td><?= e($l['action']) ?></td><td><?= e($l['details'] ?? '') ?></td><td><?= e($l['ip_address'] ?? '') ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <h2 style="color:var(--gold);font-size:1.2rem;margin-bottom:1rem;">Login Attempts</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Time</th><th>Email</th><th>IP</th><th>Result</th></tr></thead>
            <tbody>
                <?php foreach ($attempts as $a): ?>
                    <tr><td><?= e($a['attempted_at']) ?></td><td><?= e($a['email']) ?></td><td><?= e($a['ip_address']) ?></td><td><?= (int)$a['success'] === 1 ? 'Success' : 'Failed' ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
    renderAdminFooter();
}

function renderAdminBackups(): void
{
    $admin = requireAdmin('*');
    $dbPath = dirname(__DIR__) . '/database/auto_ihssen.sqlite';

    if (isset($_GET['download']) && $_GET['download'] === 'sqlite' && file_exists($dbPath)) {
        logActivity((int)$admin['id'], 'database_backup_downloaded', 'system', null, 'SQLite backup');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="auto-ihssen-backup-' . date('Ymd-His') . '.sqlite"');
        header('Content-Length: ' . filesize($dbPath));
        readfile($dbPath);
        exit;
    }

    renderAdminHeader('Database Backups', $admin, 'backups');
    ?>
    <div class="card card-body">
        <h2 style="margin:0 0 0.75rem;color:var(--ivory);">SQLite Database Backup</h2>
        <p style="color:var(--text-secondary);margin-bottom:1.5rem;">Download a full consistent copy of the AUTO IHSSEN database.</p>
        <a href="/admin/backups?download=sqlite" class="btn btn-primary">Download Database Backup (.sqlite)</a>
    </div>
    <?php
    renderAdminFooter();
}
