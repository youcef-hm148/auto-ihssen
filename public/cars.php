<?php
declare(strict_types=1);

$pdo = getDB();
$showDemo = getSetting('show_demo_vehicles', '1') === '1';

$search = trim((string)($_GET['q'] ?? ''));
$category = trim((string)($_GET['category'] ?? ''));
$transmission = trim((string)($_GET['transmission'] ?? ''));
$fuel = trim((string)($_GET['fuel'] ?? ''));
$seats = (int)($_GET['seats'] ?? 0);
$maxPrice = (float)($_GET['max_price'] ?? 0);
$availability = trim((string)($_GET['availability'] ?? ''));
$sort = trim((string)($_GET['sort'] ?? 'featured'));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 9;
$offset = ($page - 1) * $perPage;

$where = ['v.is_published = 1', 'v.deleted_at IS NULL', 'c.is_enabled = 1'];
$params = [];

if (!$showDemo) {
    $where[] = 'v.is_demo = 0';
}
if ($search !== '') {
    $where[] = '(v.name LIKE ? OR v.brand LIKE ? OR v.model LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($category !== '') {
    $where[] = 'c.slug = ?';
    $params[] = $category;
}
if ($transmission !== '') {
    $where[] = 'v.transmission = ?';
    $params[] = $transmission;
}
if ($fuel !== '') {
    $where[] = 'v.fuel_type = ?';
    $params[] = $fuel;
}
if ($seats > 0) {
    $where[] = 'v.seats >= ?';
    $params[] = $seats;
}
if ($maxPrice > 0) {
    $where[] = 'v.daily_price <= ?';
    $params[] = $maxPrice;
}
if ($availability !== '') {
    $where[] = 'v.availability_status = ?';
    $params[] = $availability;
}

$orderBy = match ($sort) {
    'price_asc' => 'v.daily_price ASC',
    'price_desc' => 'v.daily_price DESC',
    'newest' => 'v.year DESC',
    default => 'v.is_featured DESC, v.created_at DESC',
};

$whereSql = implode(' AND ', $where);

$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM vehicles v JOIN vehicle_categories c ON c.id = v.category_id WHERE {$whereSql}");
$stmtCount->execute($params);
$totalRows = (int)$stmtCount->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));

$stmt = $pdo->prepare("
    SELECT v.*, c.name_en AS category_name_en, c.name_fr AS category_name_fr, c.name_ar AS category_name_ar
    FROM vehicles v
    JOIN vehicle_categories c ON c.id = v.category_id
    WHERE {$whereSql}
    ORDER BY {$orderBy}
    LIMIT {$perPage} OFFSET {$offset}
");
$stmt->execute($params);
$vehicles = $stmt->fetchAll();

$categories = $pdo->query('SELECT * FROM vehicle_categories WHERE is_enabled = 1 ORDER BY sort_order ASC')->fetchAll();

$pageTitle = t('catalog_title') . ' — ' . getSetting('business_name', 'AUTO IHSSEN');
$pageDesc = t('catalog_subtitle');
require dirname(__DIR__) . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-header">
            <span class="section-eyebrow">AUTO IHSSEN</span>
            <h1 class="section-title"><?= e(t('catalog_title')) ?></h1>
            <p class="section-subtitle"><?= e(t('catalog_subtitle')) ?></p>
        </div>

        <form method="GET" action="/cars" class="card card-body" style="margin-bottom: 2rem;">
            <div class="grid-4">
                <div class="form-group">
                    <label class="form-label" for="f-q"><?= e(t('filter_search')) ?></label>
                    <input type="text" id="f-q" name="q" value="<?= e($search) ?>" class="form-control" placeholder="<?= e(t('filter_search')) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="f-cat"><?= e(t('search_category')) ?></label>
                    <select id="f-cat" name="category" class="form-control">
                        <option value=""><?= e(t('search_all_categories')) ?></option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat['slug']) ?>" <?= $category === $cat['slug'] ? 'selected' : '' ?>><?= e(localized($cat, 'name')) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="f-trans"><?= e(t('filter_transmission')) ?></label>
                    <select id="f-trans" name="transmission" class="form-control">
                        <option value="">All</option>
                        <option value="Automatic" <?= $transmission === 'Automatic' ? 'selected' : '' ?>>Automatic</option>
                        <option value="Manual" <?= $transmission === 'Manual' ? 'selected' : '' ?>>Manual</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="f-fuel"><?= e(t('filter_fuel')) ?></label>
                    <select id="f-fuel" name="fuel" class="form-control">
                        <option value="">All</option>
                        <option value="Petrol" <?= $fuel === 'Petrol' ? 'selected' : '' ?>>Petrol</option>
                        <option value="Diesel" <?= $fuel === 'Diesel' ? 'selected' : '' ?>>Diesel</option>
                        <option value="Hybrid" <?= $fuel === 'Hybrid' ? 'selected' : '' ?>>Hybrid</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="f-seats"><?= e(t('filter_seats')) ?></label>
                    <select id="f-seats" name="seats" class="form-control">
                        <option value="0">Any</option>
                        <option value="4" <?= $seats === 4 ? 'selected' : '' ?>>4+</option>
                        <option value="5" <?= $seats === 5 ? 'selected' : '' ?>>5+</option>
                        <option value="7" <?= $seats === 7 ? 'selected' : '' ?>>7+</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="f-price"><?= e(t('filter_max_price')) ?></label>
                    <input type="number" id="f-price" name="max_price" value="<?= $maxPrice > 0 ? (int)$maxPrice : '' ?>" class="form-control" min="0" step="500">
                </div>
                <div class="form-group">
                    <label class="form-label" for="f-avail"><?= e(t('filter_availability')) ?></label>
                    <select id="f-avail" name="availability" class="form-control">
                        <option value="">All</option>
                        <option value="available" <?= $availability === 'available' ? 'selected' : '' ?>><?= e(t('status_available')) ?></option>
                        <option value="reserved" <?= $availability === 'reserved' ? 'selected' : '' ?>><?= e(t('status_reserved')) ?></option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="f-sort"><?= e(t('filter_sort')) ?></label>
                    <select id="f-sort" name="sort" class="form-control">
                        <option value="featured" <?= $sort === 'featured' ? 'selected' : '' ?>><?= e(t('sort_featured')) ?></option>
                        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>><?= e(t('sort_price_asc')) ?></option>
                        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>><?= e(t('sort_price_desc')) ?></option>
                        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>><?= e(t('sort_newest')) ?></option>
                    </select>
                </div>
            </div>
            <div style="margin-top: 1rem; display: flex; gap: 0.75rem; flex-wrap: wrap;">
                <button type="submit" class="btn btn-primary btn-sm"><?= e(t('filter_apply')) ?></button>
                <a href="/cars" class="btn btn-ghost btn-sm"><?= e(t('filter_reset')) ?></a>
            </div>
        </form>

        <?php if (count($vehicles) === 0): ?>
            <div class="alert alert-info"><?= e(t('no_vehicles')) ?></div>
        <?php else: ?>
            <div class="grid-3">
                <?php foreach ($vehicles as $v): ?>
                    <?php require dirname(__DIR__) . '/includes/vehicle_card.php'; ?>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <div style="display:flex;justify-content:center;gap:0.5rem;margin-top:2.5rem;">
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <?php $q = $_GET; $q['page'] = $p; ?>
                        <a href="/cars?<?= e(http_build_query($q)) ?>" class="btn btn-sm <?= $p === $page ? 'btn-primary' : 'btn-ghost' ?>"><?= $p ?></a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
