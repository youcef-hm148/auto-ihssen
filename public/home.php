<?php
declare(strict_types=1);

$pdo = getDB();
$showDemo = getSetting('show_demo_vehicles', '1') === '1';
$demoClause = $showDemo ? '' : ' AND v.is_demo = 0';

$categories = $pdo->query('SELECT * FROM vehicle_categories WHERE is_enabled = 1 ORDER BY sort_order ASC')->fetchAll();

$featuredVehicles = $pdo->query("
    SELECT v.*, c.name_en AS category_name_en, c.name_fr AS category_name_fr, c.name_ar AS category_name_ar
    FROM vehicles v
    JOIN vehicle_categories c ON c.id = v.category_id
    WHERE v.is_published = 1 AND v.deleted_at IS NULL {$demoClause}
    ORDER BY v.is_featured DESC, v.created_at DESC
    LIMIT 6
")->fetchAll();

$enabledServices = $pdo->query('SELECT * FROM services WHERE is_enabled = 1 ORDER BY sort_order ASC')->fetchAll();
$approvedReviews = $pdo->query('SELECT * FROM reviews WHERE is_approved = 1 ORDER BY created_at DESC LIMIT 6')->fetchAll();
$publishedFaqs = $pdo->query('SELECT * FROM faqs WHERE is_published = 1 ORDER BY sort_order ASC LIMIT 6')->fetchAll();

// Real DB stats
$statTotalVehicles = (int)$pdo->query("SELECT COUNT(*) FROM vehicles WHERE is_published = 1 AND deleted_at IS NULL {$demoClause}")->fetchColumn();
$statAvailableVehicles = (int)$pdo->query("SELECT COUNT(*) FROM vehicles WHERE is_published = 1 AND availability_status = 'available' AND deleted_at IS NULL {$demoClause}")->fetchColumn();
$statCategories = count($categories);
$statCompletedBookings = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'completed'")->fetchColumn();

$pageTitle = getSetting('business_name', 'AUTO IHSSEN') . ' — ' . t('hero_title');
$pageDesc = t('hero_desc');
require dirname(__DIR__) . '/includes/header.php';
?>

<section class="hero">
    <div class="hero-bg">
        <img src="/assets/images/hero-luxury-car.jpg" alt="AUTO IHSSEN — Koléa, Tipaza">
    </div>
    <div class="container hero-content">
        <span class="section-eyebrow"><?= e(t('hero_eyebrow')) ?></span>
        <h1 class="hero-title"><?= e(t('hero_title')) ?></h1>
        <p class="hero-desc"><?= e(t('hero_desc')) ?></p>
        <div class="hero-ctas">
            <a href="/cars" class="btn btn-primary"><?= e(t('cta_explore')) ?></a>
            <a href="/contact" class="btn btn-outline"><?= e(t('cta_contact')) ?></a>
        </div>
    </div>
</section>

<div class="container search-bar-wrap">
    <form action="/booking" method="GET" class="search-bar-card">
        <div class="search-bar-grid">
            <div class="form-group">
                <label class="form-label" for="home-pickup"><?= e(t('search_pickup')) ?></label>
                <input type="date" id="home-pickup" name="pickup_date" class="form-control" min="<?= date('Y-m-d') ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="home-return"><?= e(t('search_return')) ?></label>
                <input type="date" id="home-return" name="return_date" class="form-control" min="<?= date('Y-m-d') ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="home-cat"><?= e(t('search_category')) ?></label>
                <select id="home-cat" name="category" class="form-control">
                    <option value=""><?= e(t('search_all_categories')) ?></option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat['slug']) ?>"><?= e(localized($cat, 'name')) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="home-loc"><?= e(t('booking_pickup_loc')) ?></label>
                <input type="text" id="home-loc" name="pickup_location" class="form-control" value="Koléa, Tipaza">
            </div>
            <button type="submit" class="btn btn-primary"><?= e(t('search_btn')) ?></button>
        </div>
    </form>
</div>

<section class="section">
    <div class="container">
        <div class="section-header">
            <span class="section-eyebrow"><?= e(t('featured_eyebrow')) ?></span>
            <h2 class="section-title"><?= e(t('featured_title')) ?></h2>
            <p class="section-subtitle"><?= e(t('featured_subtitle')) ?></p>
        </div>
        <div class="grid-3">
            <?php foreach ($featuredVehicles as $v): ?>
                <?php require dirname(__DIR__) . '/includes/vehicle_card.php'; ?>
            <?php endforeach; ?>
        </div>
        <div style="margin-top: 2.25rem; text-align: center;">
            <a href="/cars" class="btn btn-outline"><?= e(t('cta_explore')) ?></a>
        </div>
    </div>
</section>

<section class="section" style="background: rgba(255,255,255,0.015); border-block: 1px solid var(--border-subtle);">
    <div class="container">
        <div class="section-header">
            <span class="section-eyebrow"><?= e(t('why_eyebrow')) ?></span>
            <h2 class="section-title"><?= e(t('why_title')) ?></h2>
        </div>
        <div class="grid-3">
            <div class="card card-body">
                <span class="badge badge-gold" style="margin-bottom: 1rem;">01</span>
                <h3 style="margin:0 0 0.5rem; color: var(--ivory);"><?= e(t('why_1_title')) ?></h3>
                <p style="margin:0; color: var(--text-secondary);"><?= e(t('why_1_desc')) ?></p>
            </div>
            <div class="card card-body">
                <span class="badge badge-gold" style="margin-bottom: 1rem;">02</span>
                <h3 style="margin:0 0 0.5rem; color: var(--ivory);"><?= e(t('why_2_title')) ?></h3>
                <p style="margin:0; color: var(--text-secondary);"><?= e(t('why_2_desc')) ?></p>
            </div>
            <div class="card card-body">
                <span class="badge badge-gold" style="margin-bottom: 1rem;">03</span>
                <h3 style="margin:0 0 0.5rem; color: var(--ivory);"><?= e(t('why_3_title')) ?></h3>
                <p style="margin:0; color: var(--text-secondary);"><?= e(t('why_3_desc')) ?></p>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-header">
            <span class="section-eyebrow"><?= e(t('how_eyebrow')) ?></span>
            <h2 class="section-title"><?= e(t('how_title')) ?></h2>
        </div>
        <div class="grid-3">
            <div class="card card-body">
                <h3 style="margin:0 0 0.5rem; color: var(--gold);"><?= e(t('how_1_title')) ?></h3>
                <p style="margin:0; color: var(--text-secondary);"><?= e(t('how_1_desc')) ?></p>
            </div>
            <div class="card card-body">
                <h3 style="margin:0 0 0.5rem; color: var(--gold);"><?= e(t('how_2_title')) ?></h3>
                <p style="margin:0; color: var(--text-secondary);"><?= e(t('how_2_desc')) ?></p>
            </div>
            <div class="card card-body">
                <h3 style="margin:0 0 0.5rem; color: var(--gold);"><?= e(t('how_3_title')) ?></h3>
                <p style="margin:0; color: var(--text-secondary);"><?= e(t('how_3_desc')) ?></p>
            </div>
        </div>
    </div>
</section>

<section class="section" style="background: rgba(255,255,255,0.015); border-block: 1px solid var(--border-subtle);">
    <div class="container">
        <div class="section-header">
            <span class="section-eyebrow"><?= e(t('services_eyebrow')) ?></span>
            <h2 class="section-title"><?= e(t('services_title')) ?></h2>
        </div>
        <?php if (count($enabledServices) > 0): ?>
            <div class="grid-3">
                <?php foreach ($enabledServices as $srv): ?>
                    <div class="card card-body">
                        <h3 style="margin:0 0 0.5rem; color: var(--ivory);"><?= e(localized($srv, 'title')) ?></h3>
                        <p style="margin:0; color: var(--text-secondary);"><?= e(localized($srv, 'description')) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <?= e(t('services_disabled_note')) ?>
                <div style="margin-top: 0.75rem;">
                    <a href="/contact" class="btn btn-outline btn-sm"><?= e(t('cta_contact')) ?></a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if (count($approvedReviews) > 0): ?>
<section class="section">
    <div class="container">
        <div class="section-header">
            <span class="section-eyebrow"><?= e(t('reviews_eyebrow')) ?></span>
            <h2 class="section-title"><?= e(t('reviews_title')) ?></h2>
        </div>
        <div class="grid-3">
            <?php foreach ($approvedReviews as $rev): ?>
                <div class="card card-body">
                    <div style="color: var(--gold); margin-bottom: 0.5rem;"><?= str_repeat('★', max(1, min(5, (int)$rev['rating']))) ?></div>
                    <p style="margin: 0 0 1rem; color: var(--ivory);">"<?= e($rev['comment']) ?>"</p>
                    <div style="font-size: 0.85rem; color: var(--text-secondary);"><?= e($rev['customer_name']) ?> • <?= e($rev['source']) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section">
    <div class="container">
        <div class="grid-4">
            <div class="card card-body" style="text-align:center;">
                <div class="price-tag" style="font-size:2rem;"><?= $statTotalVehicles ?></div>
                <div style="color:var(--text-secondary);font-size:0.9rem;"><?= e(t('stats_vehicles')) ?></div>
            </div>
            <div class="card card-body" style="text-align:center;">
                <div class="price-tag" style="font-size:2rem;"><?= $statAvailableVehicles ?></div>
                <div style="color:var(--text-secondary);font-size:0.9rem;"><?= e(t('stats_available')) ?></div>
            </div>
            <div class="card card-body" style="text-align:center;">
                <div class="price-tag" style="font-size:2rem;"><?= $statCategories ?></div>
                <div style="color:var(--text-secondary);font-size:0.9rem;"><?= e(t('stats_categories')) ?></div>
            </div>
            <div class="card card-body" style="text-align:center;">
                <div class="price-tag" style="font-size:2rem;"><?= $statCompletedBookings ?></div>
                <div style="color:var(--text-secondary);font-size:0.9rem;"><?= e(t('stats_completed')) ?></div>
            </div>
        </div>
    </div>
</section>

<section class="section" style="background: rgba(255,255,255,0.015); border-top: 1px solid var(--border-subtle);">
    <div class="container grid-2" style="align-items: center;">
        <div>
            <span class="section-eyebrow"><?= e(t('location_eyebrow')) ?></span>
            <h2 class="section-title"><?= e(t('location_title')) ?></h2>
            <p style="color: var(--text-secondary); margin-bottom: 1rem;">
                <?= e(getSetting('address', 'JQP9+47R, Koléa, Tipaza, Algeria')) ?><br>
                <?= e(getSetting('opening_hours', '10:00 – 23:00')) ?>
            </p>
            <a href="<?= e(getSetting('maps_url', 'https://www.google.com/maps/place/AUTO+IHSSEN/')) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline">
                <?= e(t('open_maps')) ?> ↗
            </a>
        </div>
        <div class="card" style="height: 320px;">
            <iframe
                title="AUTO IHSSEN Koléa Location"
                width="100%"
                height="100%"
                style="border:0; filter: grayscale(20%) invert(90%) contrast(92%);"
                loading="lazy"
                src="https://maps.google.com/maps?q=36.6353698,2.7681451&z=15&output=embed">
            </iframe>
        </div>
    </div>
</section>

<?php if (count($publishedFaqs) > 0): ?>
<section class="section">
    <div class="container" style="max-width: 860px;">
        <div class="section-header">
            <span class="section-eyebrow"><?= e(t('faq_eyebrow')) ?></span>
            <h2 class="section-title"><?= e(t('faq_title')) ?></h2>
        </div>
        <?php foreach ($publishedFaqs as $faq): ?>
            <div class="faq-item">
                <button type="button" class="faq-trigger">
                    <span><?= e(localized($faq, 'question')) ?></span>
                    <span style="color:var(--gold);">+</span>
                </button>
                <div class="faq-body"><?= e(localized($faq, 'answer')) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
