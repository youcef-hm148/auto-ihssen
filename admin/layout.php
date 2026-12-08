<?php
declare(strict_types=1);

function renderAdminHeader(string $title, array $admin, string $activeSlug): void
{
    $nav = [
        ['slug' => 'dashboard', 'href' => '/admin', 'label' => 'Dashboard', 'perm' => null],
        ['slug' => 'cars', 'href' => '/admin/cars', 'label' => 'Vehicles', 'perm' => 'cars'],
        ['slug' => 'categories', 'href' => '/admin/categories', 'label' => 'Categories', 'perm' => 'categories'],
        ['slug' => 'bookings', 'href' => '/admin/bookings', 'label' => 'Bookings', 'perm' => 'bookings'],
        ['slug' => 'customers', 'href' => '/admin/customers', 'label' => 'Customers', 'perm' => 'customers'],
        ['slug' => 'reviews', 'href' => '/admin/reviews', 'label' => 'Reviews', 'perm' => 'reviews'],
        ['slug' => 'messages', 'href' => '/admin/messages', 'label' => 'Messages', 'perm' => 'messages'],
        ['slug' => 'pages', 'href' => '/admin/pages', 'label' => 'Pages & Services', 'perm' => 'pages'],
        ['slug' => 'media', 'href' => '/admin/media', 'label' => 'Media Library', 'perm' => 'media'],
        ['slug' => 'settings', 'href' => '/admin/settings', 'label' => 'Settings', 'perm' => 'settings'],
        ['slug' => 'users', 'href' => '/admin/users', 'label' => 'Users & Roles', 'perm' => '*'],
        ['slug' => 'security', 'href' => '/admin/security', 'label' => 'Security Logs', 'perm' => '*'],
        ['slug' => 'backups', 'href' => '/admin/backups', 'label' => 'Backups', 'perm' => '*'],
    ];
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= e($title) ?> — AUTO IHSSEN Admin</title>
        <link rel="stylesheet" href="/assets/css/style.css">
    </head>
    <body>
    <div class="admin-shell">
        <aside class="admin-sidebar">
            <a href="/" class="brand-logo" style="margin-bottom: 1.25rem; padding: 0.5rem;">
                <span class="brand-mark">AI</span>
                <span>AUTO IHSSEN</span>
            </a>
            <?php foreach ($nav as $item): ?>
                <?php if ($item['perm'] === null || hasPermission($admin, $item['perm'])): ?>
                    <a href="<?= e($item['href']) ?>" class="admin-nav-item <?= $activeSlug === $item['slug'] ? 'active' : '' ?>">
                        <?= e($item['label']) ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
            <div style="margin-top: auto; padding-top: 1.5rem; border-top: 1px solid var(--border-subtle);">
                <div style="font-size:0.8rem;color:var(--text-secondary);padding:0 0.5rem 0.65rem;">
                    <?= e($admin['name']) ?><br>
                    <span style="color:var(--gold);"><?= e($admin['role_name']) ?></span>
                </div>
                <a href="/" class="admin-nav-item">View Public Site ↗</a>
                <a href="/admin/logout" class="admin-nav-item" style="color:var(--error);">Logout</a>
            </div>
        </aside>
        <main class="admin-main">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.75rem;flex-wrap:wrap;gap:1rem;">
                <h1 style="margin:0;font-family:var(--font-display);font-size:2rem;color:var(--ivory);"><?= e($title) ?></h1>
            </div>
    <?php
}

function renderAdminFooter(): void
{
    ?>
        </main>
    </div>
    <script src="/assets/js/app.js"></script>
    </body>
    </html>
    <?php
}
