<?php
declare(strict_types=1);

function renderRobotsTxt(): void
{
    header('Content-Type: text/plain; charset=UTF-8');
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8080';
    echo "User-agent: *\nAllow: /\nDisallow: /admin\nSitemap: {$scheme}://{$host}/sitemap.xml\n";
}

function renderSitemapXml(): void
{
    header('Content-Type: application/xml; charset=UTF-8');
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8080';
    $base = "{$scheme}://{$host}";

    $urls = ['/', '/cars', '/booking', '/about', '/services', '/faq', '/contact', '/terms', '/privacy', '/cancellation'];
    $pdo = getDB();
    $showDemo = getSetting('show_demo_vehicles', '1') === '1';
    $demoClause = $showDemo ? '' : ' AND is_demo = 0';
    $slugs = $pdo->query("SELECT slug FROM vehicles WHERE is_published = 1 AND deleted_at IS NULL {$demoClause}")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($slugs as $slug) {
        $urls[] = '/cars/' . $slug;
    }

    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as $u) {
        echo "  <url><loc>" . e($base . $u) . "</loc></url>\n";
    }
    echo "</urlset>\n";
}
