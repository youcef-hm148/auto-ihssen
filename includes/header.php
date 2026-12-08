<?php
declare(strict_types=1);
$lang = getCurrentLang();
$dir = isRtl($lang) ? 'rtl' : 'ltr';
$siteName = getSetting('business_name', 'AUTO IHSSEN');
$pageTitle = $pageTitle ?? ($siteName . ' — ' . t('hero_title'));
$pageDesc = $pageDesc ?? t('hero_desc');
$currentPath = strtok($_SERVER['REQUEST_URI'] ?? '/', '?') ?: '/';
$showDemoBanner = getSetting('show_demo_vehicles', '1') === '1';

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost:8080';
$canonicalUrl = $scheme . '://' . $host . $currentPath;

$localBusinessLd = [
    '@context' => 'https://schema.org',
    '@type' => 'AutoRental',
    'name' => $siteName,
    'address' => [
        '@type' => 'PostalAddress',
        'streetAddress' => getSetting('address', 'JQP9+47R, Koléa'),
        'addressLocality' => 'Koléa',
        'addressRegion' => 'Tipaza',
        'addressCountry' => 'DZ',
    ],
    'geo' => [
        '@type' => 'GeoCoordinates',
        'latitude' => (float)getSetting('latitude', '36.6353698'),
        'longitude' => (float)getSetting('longitude', '2.7681451'),
    ],
    'url' => $scheme . '://' . $host,
    'hasMap' => getSetting('maps_url', 'https://www.google.com/maps/place/AUTO+IHSSEN/'),
];
if ($phone = getSetting('phone')) {
    $localBusinessLd['telephone'] = $phone;
}
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= e($dir) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDesc) ?>">
    <link rel="canonical" href="<?= e($canonicalUrl) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($pageDesc) ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= e($canonicalUrl) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <script type="application/ld+json"><?= json_encode($localBusinessLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
</head>
<body>
<?php if ($showDemoBanner): ?>
    <div style="background: rgba(200, 169, 107, 0.14); border-bottom: 1px solid rgba(200, 169, 107, 0.3); padding: 0.45rem 1rem; text-align: center; font-size: 0.82rem; color: #F5F3EE;">
        <strong style="color: #C8A96B;">DEMO</strong> — <?= e(t('demo_banner')) ?>
    </div>
<?php endif; ?>

<header class="navbar">
    <div class="container navbar-inner">
        <a href="/" class="brand-logo">
            <span class="brand-mark">AI</span>
            <span><?= e($siteName) ?></span>
        </a>

        <nav id="primary-nav-links" class="nav-links" aria-label="Main navigation">
            <a href="/" class="nav-link <?= $currentPath === '/' ? 'active' : '' ?>"><?= e(t('nav_home')) ?></a>
            <a href="/cars" class="nav-link <?= str_starts_with($currentPath, '/cars') ? 'active' : '' ?>"><?= e(t('nav_fleet')) ?></a>
            <a href="/services" class="nav-link <?= $currentPath === '/services' ? 'active' : '' ?>"><?= e(t('nav_services')) ?></a>
            <a href="/about" class="nav-link <?= $currentPath === '/about' ? 'active' : '' ?>"><?= e(t('nav_about')) ?></a>
            <a href="/contact" class="nav-link <?= $currentPath === '/contact' ? 'active' : '' ?>"><?= e(t('nav_contact')) ?></a>
            <a href="/faq" class="nav-link <?= $currentPath === '/faq' ? 'active' : '' ?>"><?= e(t('nav_faq')) ?></a>
        </nav>

        <div class="nav-actions">
            <div class="lang-switcher" role="group" aria-label="Language switcher">
                <a href="<?= e(langSwitchUrl('fr')) ?>" class="lang-btn <?= $lang === 'fr' ? 'active' : '' ?>">FR</a>
                <a href="<?= e(langSwitchUrl('en')) ?>" class="lang-btn <?= $lang === 'en' ? 'active' : '' ?>">EN</a>
                <a href="<?= e(langSwitchUrl('ar')) ?>" class="lang-btn <?= $lang === 'ar' ? 'active' : '' ?>">AR</a>
            </div>
            <a href="/booking" class="btn btn-primary btn-sm"><?= e(t('nav_book')) ?></a>
            <button type="button" id="mobile-nav-toggle" class="mobile-toggle" aria-label="Toggle Menu">☰</button>
        </div>
    </div>
</header>
<main>
