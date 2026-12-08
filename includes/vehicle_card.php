<?php
declare(strict_types=1);
/**
 * Reusable Vehicle Card partial.
 * Expects $v (vehicle row joined with category_name_en/fr/ar).
 */
$statusClass = match ($v['availability_status'] ?? 'available') {
    'available' => 'badge-available',
    'reserved' => 'badge-reserved',
    default => 'badge-unavailable',
};
$statusLabel = match ($v['availability_status'] ?? 'available') {
    'available' => t('status_available'),
    'reserved' => t('status_reserved'),
    'maintenance' => t('status_maintenance'),
    default => t('status_unavailable'),
};
$catName = localized($v, 'category_name');
$img = $v['main_image'] ?: '/assets/images/car-sedan-demo.jpg';
?>
<article class="card vehicle-card">
    <a href="/cars/<?= e($v['slug']) ?>" class="vehicle-thumb">
        <img src="<?= e($img) ?>" alt="<?= e($v['brand'] . ' ' . $v['model']) ?>" loading="lazy">
        <div class="badge-row">
            <span class="badge <?= e($statusClass) ?>"><?= e($statusLabel) ?></span>
            <?php if ((int)$v['is_demo'] === 1): ?>
                <span class="badge badge-demo"><?= e(t('demo_badge')) ?></span>
            <?php endif; ?>
        </div>
    </a>
    <div class="card-body" style="display:flex;flex-direction:column;flex:1;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;margin-bottom:0.35rem;">
            <span style="font-size:0.78rem;color:var(--gold);text-transform:uppercase;letter-spacing:0.08em;font-weight:600;"><?= e($catName) ?></span>
            <span style="font-size:0.8rem;color:var(--text-secondary);"><?= (int)$v['year'] ?></span>
        </div>
        <h3 style="margin:0 0 0.25rem;font-size:1.15rem;color:var(--ivory);">
            <a href="/cars/<?= e($v['slug']) ?>"><?= e($v['name']) ?></a>
        </h3>
        <p style="margin:0;font-size:0.88rem;color:var(--text-secondary);"><?= e($v['brand'] . ' ' . $v['model']) ?></p>

        <div class="vehicle-specs-mini">
            <span>⚙ <?= e($v['transmission']) ?></span>
            <span>⛽ <?= e($v['fuel_type']) ?></span>
            <span>👤 <?= (int)$v['seats'] ?> <?= e(t('seats')) ?></span>
        </div>

        <div class="vehicle-footer">
            <div>
                <span class="price-tag"><?= e(formatPrice((float)$v['daily_price'], $v['currency'])) ?></span>
                <span class="price-unit"><?= e(t('per_day')) ?></span>
            </div>
            <a href="/cars/<?= e($v['slug']) ?>" class="btn btn-outline btn-sm"><?= e(t('view_details')) ?></a>
        </div>
    </div>
</article>
