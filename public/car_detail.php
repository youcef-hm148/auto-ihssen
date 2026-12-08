<?php
declare(strict_types=1);

$pdo = getDB();
$showDemo = getSetting('show_demo_vehicles', '1') === '1';
$demoClause = $showDemo ? '' : ' AND v.is_demo = 0';

$stmt = $pdo->prepare("
    SELECT v.*, c.name_en AS category_name_en, c.name_fr AS category_name_fr, c.name_ar AS category_name_ar
    FROM vehicles v
    JOIN vehicle_categories c ON c.id = v.category_id
    WHERE v.slug = ? AND v.is_published = 1 AND v.deleted_at IS NULL {$demoClause}
");
$stmt->execute([$slug]);
$vehicle = $stmt->fetch();

if (!$vehicle) {
    http_response_code(404);
    $pageTitle = '404 — Vehicle Not Found';
    require dirname(__DIR__) . '/includes/header.php';
    echo '<section class="section"><div class="container"><h1>404</h1><p>Vehicle not found.</p><a href="/cars" class="btn btn-primary">' . e(t('cta_explore')) . '</a></div></section>';
    require dirname(__DIR__) . '/includes/footer.php';
    return;
}

$stmtImgs = $pdo->prepare('SELECT * FROM vehicle_images WHERE vehicle_id = ? ORDER BY sort_order ASC, id ASC');
$stmtImgs->execute([(int)$vehicle['id']]);
$images = $stmtImgs->fetchAll();
if (count($images) === 0 && !empty($vehicle['main_image'])) {
    $images = [['image_path' => $vehicle['main_image']]];
}

$stmtRel = $pdo->prepare("
    SELECT v.*, c.name_en AS category_name_en, c.name_fr AS category_name_fr, c.name_ar AS category_name_ar
    FROM vehicles v
    JOIN vehicle_categories c ON c.id = v.category_id
    WHERE v.category_id = ? AND v.id != ? AND v.is_published = 1 AND v.deleted_at IS NULL {$demoClause}
    LIMIT 3
");
$stmtRel->execute([(int)$vehicle['category_id'], (int)$vehicle['id']]);
$related = $stmtRel->fetchAll();

$statusClass = match ($vehicle['availability_status']) {
    'available' => 'badge-available',
    'reserved' => 'badge-reserved',
    default => 'badge-unavailable',
};
$statusLabel = match ($vehicle['availability_status']) {
    'available' => t('status_available'),
    'reserved' => t('status_reserved'),
    'maintenance' => t('status_maintenance'),
    default => t('status_unavailable'),
};

$pageTitle = $vehicle['name'] . ' — ' . getSetting('business_name', 'AUTO IHSSEN');
$pageDesc = localized($vehicle, 'description');
require dirname(__DIR__) . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div style="margin-bottom: 1.5rem;">
            <a href="/cars" style="color: var(--gold); font-size: 0.9rem;">← <?= e(t('nav_fleet')) ?></a>
        </div>

        <div class="grid-2" style="align-items: start; gap: 2.5rem;">
            <div>
                <div class="card" style="aspect-ratio: 16/10; background: #0B0C0E;">
                    <img id="vehicle-main-photo" src="<?= e($images[0]['image_path'] ?? '/assets/images/car-sedan-demo.jpg') ?>" alt="<?= e($vehicle['name']) ?>" style="width:100%;height:100%;object-fit:cover;">
                </div>
                <?php if (count($images) > 1): ?>
                    <div style="display:flex;gap:0.75rem;margin-top:0.85rem;flex-wrap:wrap;">
                        <?php foreach ($images as $img): ?>
                            <button type="button" class="gallery-thumb" data-src="<?= e($img['image_path']) ?>" style="width:88px;height:60px;padding:0;border:1px solid var(--border-subtle);border-radius:8px;overflow:hidden;cursor:pointer;background:#000;">
                                <img src="<?= e($img['image_path']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div>
                <div style="display:flex;gap:0.5rem;align-items:center;margin-bottom:0.75rem;flex-wrap:wrap;">
                    <span class="badge badge-gold"><?= e(localized($vehicle, 'category_name')) ?></span>
                    <span class="badge <?= e($statusClass) ?>"><?= e($statusLabel) ?></span>
                    <?php if ((int)$vehicle['is_demo'] === 1): ?>
                        <span class="badge badge-demo"><?= e(t('demo_badge')) ?></span>
                    <?php endif; ?>
                </div>

                <h1 class="section-title" style="margin-bottom: 0.25rem;"><?= e($vehicle['name']) ?></h1>
                <p style="color: var(--text-secondary); margin: 0 0 1.25rem;"><?= e($vehicle['brand'] . ' ' . $vehicle['model'] . ' • ' . $vehicle['year']) ?></p>

                <div class="card card-body" style="margin-bottom: 1.5rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
                    <div>
                        <div class="price-tag" style="font-size:1.75rem;"><?= e(formatPrice((float)$vehicle['daily_price'], $vehicle['currency'])) ?> <span class="price-unit"><?= e(t('per_day')) ?></span></div>
                        <?php if (!empty($vehicle['weekly_price'])): ?>
                            <div style="color:var(--text-secondary);font-size:0.9rem;"><?= e(formatPrice((float)$vehicle['weekly_price'], $vehicle['currency'])) ?> <?= e(t('per_week')) ?></div>
                        <?php endif; ?>
                    </div>
                    <a href="/booking?vehicle_id=<?= (int)$vehicle['id'] ?>" class="btn btn-primary"><?= e(t('book_now')) ?></a>
                </div>

                <h3 style="color:var(--ivory);margin:0 0 0.75rem;"><?= e(t('vehicle_specs')) ?></h3>
                <div class="grid-2" style="gap:0.75rem;margin-bottom:1.5rem;">
                    <div class="card card-body" style="padding:0.85rem;"><strong><?= e(t('filter_transmission')) ?>:</strong> <span style="color:var(--text-secondary);"><?= e($vehicle['transmission']) ?></span></div>
                    <div class="card card-body" style="padding:0.85rem;"><strong><?= e(t('filter_fuel')) ?>:</strong> <span style="color:var(--text-secondary);"><?= e($vehicle['fuel_type']) ?></span></div>
                    <div class="card card-body" style="padding:0.85rem;"><strong><?= e(t('seats')) ?>:</strong> <span style="color:var(--text-secondary);"><?= (int)$vehicle['seats'] ?></span></div>
                    <div class="card card-body" style="padding:0.85rem;"><strong><?= e(t('doors')) ?>:</strong> <span style="color:var(--text-secondary);"><?= (int)$vehicle['doors'] ?></span></div>
                    <div class="card card-body" style="padding:0.85rem;"><strong><?= e(t('ac')) ?>:</strong> <span style="color:var(--text-secondary);"><?= (int)$vehicle['air_conditioning'] === 1 ? e(t('yes')) : e(t('no')) ?></span></div>
                    <div class="card card-body" style="padding:0.85rem;"><strong>Year:</strong> <span style="color:var(--text-secondary);"><?= (int)$vehicle['year'] ?></span></div>
                </div>

                <p style="color: var(--ivory); margin-bottom: 1.25rem;"><?= nl2br(e(localized($vehicle, 'description'))) ?></p>

                <?php if ($cond = localized($vehicle, 'rental_conditions')): ?>
                    <div class="alert alert-info">
                        <strong><?= e(t('vehicle_conditions')) ?>:</strong><br>
                        <?= nl2br(e($cond)) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if (count($related) > 0): ?>
            <div style="margin-top: 4rem;">
                <h2 class="section-title" style="font-size:1.85rem;margin-bottom:1.5rem;"><?= e(t('related_vehicles')) ?></h2>
                <div class="grid-3">
                    <?php foreach ($related as $v): ?>
                        <?php require dirname(__DIR__) . '/includes/vehicle_card.php'; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
