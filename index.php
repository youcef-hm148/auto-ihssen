<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
initApp();

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = '/' . trim($path, '/');
if ($path !== '/' && str_ends_with($path, '/')) {
    $path = rtrim($path, '/');
}

// SEO endpoints
if ($path === '/robots.txt') {
    require __DIR__ . '/public/seo.php';
    renderRobotsTxt();
    exit;
}
if ($path === '/sitemap.xml') {
    require __DIR__ . '/public/seo.php';
    renderSitemapXml();
    exit;
}

// Public routes
if ($path === '/') {
    require __DIR__ . '/public/home.php';
    exit;
}
if ($path === '/cars') {
    require __DIR__ . '/public/cars.php';
    exit;
}
if (preg_match('#^/cars/([a-z0-9\-]+)$#', $path, $m)) {
    $slug = $m[1];
    require __DIR__ . '/public/car_detail.php';
    exit;
}
if ($path === '/booking') {
    require __DIR__ . '/public/booking.php';
    exit;
}
if ($path === '/about' || $path === '/terms' || $path === '/privacy' || $path === '/cancellation') {
    require __DIR__ . '/public/pages.php';
    renderCmsPage(ltrim($path, '/'));
    exit;
}
if ($path === '/services') {
    require __DIR__ . '/public/pages.php';
    renderServicesPage();
    exit;
}
if ($path === '/faq') {
    require __DIR__ . '/public/pages.php';
    renderFaqPage();
    exit;
}
if ($path === '/contact') {
    require __DIR__ . '/public/pages.php';
    renderContactPage();
    exit;
}

// Admin routes
if ($path === '/admin/login') {
    require __DIR__ . '/admin/login.php';
    exit;
}
if ($path === '/admin/logout') {
    logoutAdmin();
    header('Location: /admin/login');
    exit;
}
if ($path === '/admin' || str_starts_with($path, '/admin/')) {
    require_once __DIR__ . '/admin/layout.php';
}
if ($path === '/admin' || $path === '/admin/dashboard') {
    require __DIR__ . '/admin/dashboard.php';
    exit;
}
if ($path === '/admin/cars') {
    require __DIR__ . '/admin/cars.php';
    exit;
}
if ($path === '/admin/categories') {
    require __DIR__ . '/admin/categories.php';
    exit;
}
if ($path === '/admin/bookings') {
    require __DIR__ . '/admin/bookings.php';
    exit;
}
if ($path === '/admin/customers') {
    require __DIR__ . '/admin/customers.php';
    exit;
}
if ($path === '/admin/reviews') {
    require __DIR__ . '/admin/layout.php';
    require __DIR__ . '/admin/reviews_messages.php';
    renderAdminReviews();
    exit;
}
if ($path === '/admin/messages') {
    require __DIR__ . '/admin/layout.php';
    require __DIR__ . '/admin/reviews_messages.php';
    renderAdminMessages();
    exit;
}
if ($path === '/admin/pages') {
    require __DIR__ . '/admin/layout.php';
    require __DIR__ . '/admin/pages_media.php';
    renderAdminPages();
    exit;
}
if ($path === '/admin/media') {
    require __DIR__ . '/admin/layout.php';
    require __DIR__ . '/admin/pages_media.php';
    renderAdminMedia();
    exit;
}
if ($path === '/admin/settings') {
    require __DIR__ . '/admin/layout.php';
    require __DIR__ . '/admin/settings_users.php';
    renderAdminSettings();
    exit;
}
if ($path === '/admin/users') {
    require __DIR__ . '/admin/layout.php';
    require __DIR__ . '/admin/settings_users.php';
    renderAdminUsers();
    exit;
}
if ($path === '/admin/security') {
    require __DIR__ . '/admin/layout.php';
    require __DIR__ . '/admin/settings_users.php';
    renderAdminSecurity();
    exit;
}
if ($path === '/admin/backups') {
    require __DIR__ . '/admin/layout.php';
    require __DIR__ . '/admin/settings_users.php';
    renderAdminBackups();
    exit;
}

// 404 fallback
http_response_code(404);
require __DIR__ . '/includes/header.php';
echo '<section class="section"><div class="container"><h1>404</h1><p>Page not found.</p><a href="/" class="btn btn-primary">' . e(t('nav_home')) . '</a></div></section>';
require __DIR__ . '/includes/footer.php';
