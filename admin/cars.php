<?php
declare(strict_types=1);

$admin = requireAdmin('cars');
$pdo = getDB();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token.';
    } else {
        $action = (string)($_POST['action'] ?? '');

        if ($action === 'save_vehicle') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim((string)($_POST['name'] ?? ''));
            $brand = trim((string)($_POST['brand'] ?? ''));
            $model = trim((string)($_POST['model'] ?? ''));
            $year = (int)($_POST['year'] ?? date('Y'));
            $categoryId = (int)($_POST['category_id'] ?? 1);
            $dailyPrice = (float)($_POST['daily_price'] ?? 0);
            $weeklyPrice = $_POST['weekly_price'] !== '' ? (float)$_POST['weekly_price'] : null;
            $transmission = (string)($_POST['transmission'] ?? 'Manual');
            $fuelType = (string)($_POST['fuel_type'] ?? 'Petrol');
            $seats = (int)($_POST['seats'] ?? 5);
            $doors = (int)($_POST['doors'] ?? 5);
            $ac = isset($_POST['air_conditioning']) ? 1 : 0;
            $avail = (string)($_POST['availability_status'] ?? 'available');
            $featured = isset($_POST['is_featured']) ? 1 : 0;
            $published = isset($_POST['is_published']) ? 1 : 0;
            $isDemo = isset($_POST['is_demo']) ? 1 : 0;
            $descEn = trim((string)($_POST['description_en'] ?? ''));
            $descFr = trim((string)($_POST['description_fr'] ?? ''));
            $descAr = trim((string)($_POST['description_ar'] ?? ''));

            if ($name === '' || $brand === '' || $model === '') {
                $error = 'Name, brand, and model are required.';
            } else {
                $uploadedImg = null;
                if (!empty($_FILES['main_image']['name'])) {
                    $uploadedImg = handleSecureImageUpload($_FILES['main_image'], $error);
                }

                if ($error === '') {
                    if ($id > 0) {
                        $existingImg = $pdo->prepare('SELECT main_image FROM vehicles WHERE id = ?');
                        $existingImg->execute([$id]);
                        $finalImg = $uploadedImg ?? ($existingImg->fetchColumn() ?: '/assets/images/car-sedan-demo.jpg');

                        $stmt = $pdo->prepare("
                            UPDATE vehicles SET
                                category_id=?, name=?, brand=?, model=?, year=?,
                                description_en=?, description_fr=?, description_ar=?,
                                daily_price=?, weekly_price=?, transmission=?, fuel_type=?,
                                seats=?, doors=?, air_conditioning=?, main_image=?,
                                availability_status=?, is_featured=?, is_published=?, is_demo=?,
                                updated_at=datetime('now')
                            WHERE id=?
                        ");
                        $stmt->execute([
                            $categoryId, $name, $brand, $model, $year,
                            $descEn, $descFr, $descAr,
                            $dailyPrice, $weeklyPrice, $transmission, $fuelType,
                            $seats, $doors, $ac, $finalImg,
                            $avail, $featured, $published, $isDemo, $id
                        ]);
                        if ($uploadedImg) {
                            $pdo->prepare('INSERT INTO vehicle_images (vehicle_id, image_path, sort_order) VALUES (?, ?, 1)')->execute([$id, $uploadedImg]);
                        }
                        logActivity((int)$admin['id'], 'vehicle_updated', 'vehicle', $id, $name);
                        $success = 'Vehicle updated successfully.';
                    } else {
                        $slug = slugify($name) . '-' . bin2hex(random_bytes(2));
                        $finalImg = $uploadedImg ?: '/assets/images/car-sedan-demo.jpg';
                        $stmt = $pdo->prepare("
                            INSERT INTO vehicles (
                                category_id, name, brand, model, year, slug,
                                description_en, description_fr, description_ar,
                                daily_price, weekly_price, currency, transmission, fuel_type,
                                seats, doors, air_conditioning, main_image,
                                availability_status, is_featured, is_published, is_demo
                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'DZD', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([
                            $categoryId, $name, $brand, $model, $year, $slug,
                            $descEn, $descFr, $descAr,
                            $dailyPrice, $weeklyPrice, $transmission, $fuelType,
                            $seats, $doors, $ac, $finalImg,
                            $avail, $featured, $published, $isDemo
                        ]);
                        $newId = (int)$pdo->lastInsertId();
                        $pdo->prepare('INSERT INTO vehicle_images (vehicle_id, image_path, sort_order) VALUES (?, ?, 1)')->execute([$newId, $finalImg]);
                        logActivity((int)$admin['id'], 'vehicle_created', 'vehicle', $newId, $name);
                        $success = 'Vehicle created successfully.';
                    }
                }
            }
        } elseif ($action === 'delete_vehicle') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id > 0) {
                $pdo->prepare("UPDATE vehicles SET deleted_at = datetime('now'), is_published = 0 WHERE id = ?")->execute([$id]);
                logActivity((int)$admin['id'], 'vehicle_deleted', 'vehicle', $id, 'Soft deleted');
                $success = 'Vehicle removed.';
            }
        } elseif ($action === 'toggle_publish') {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare("UPDATE vehicles SET is_published = CASE WHEN is_published = 1 THEN 0 ELSE 1 END WHERE id = ?")->execute([$id]);
            logActivity((int)$admin['id'], 'vehicle_toggle_publish', 'vehicle', $id);
            $success = 'Publication status updated.';
        }
    }
}

$editVehicle = null;
if (isset($_GET['edit'])) {
    $stmtEdit = $pdo->prepare('SELECT * FROM vehicles WHERE id = ? AND deleted_at IS NULL');
    $stmtEdit->execute([(int)$_GET['edit']]);
    $editVehicle = $stmtEdit->fetch() ?: null;
}

$categories = $pdo->query('SELECT * FROM vehicle_categories ORDER BY sort_order ASC')->fetchAll();
$vehicles = $pdo->query("
    SELECT v.*, c.name_en AS category_name
    FROM vehicles v
    JOIN vehicle_categories c ON c.id = v.category_id
    WHERE v.deleted_at IS NULL
    ORDER BY v.created_at DESC
")->fetchAll();

renderAdminHeader('Vehicle Management', $admin, 'cars');
?>

<?php if ($error !== ''): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<?php if ($success !== ''): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

<div class="card card-body" style="margin-bottom: 2rem;">
    <h2 style="margin:0 0 1.25rem;color:var(--gold);font-size:1.25rem;"><?= $editVehicle ? 'Edit Vehicle' : 'Add New Vehicle' ?></h2>
    <form method="POST" action="/admin/cars" enctype="multipart/form-data">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save_vehicle">
        <input type="hidden" name="id" value="<?= (int)($editVehicle['id'] ?? 0) ?>">
        <div class="grid-4" style="gap:1rem;">
            <div class="form-group">
                <label class="form-label">Display Name *</label>
                <input type="text" name="name" class="form-control" value="<?= e($editVehicle['name'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Brand *</label>
                <input type="text" name="brand" class="form-control" value="<?= e($editVehicle['brand'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Model *</label>
                <input type="text" name="model" class="form-control" value="<?= e($editVehicle['model'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Year</label>
                <input type="number" name="year" class="form-control" value="<?= (int)($editVehicle['year'] ?? date('Y')) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Category</label>
                <select name="category_id" class="form-control">
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= ((int)($editVehicle['category_id'] ?? 0) === (int)$c['id']) ? 'selected' : '' ?>><?= e($c['name_en']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Daily Price (DZD)</label>
                <input type="number" step="100" name="daily_price" class="form-control" value="<?= e((string)($editVehicle['daily_price'] ?? '6000')) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Weekly Price (DZD)</label>
                <input type="number" step="100" name="weekly_price" class="form-control" value="<?= e((string)($editVehicle['weekly_price'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Availability</label>
                <select name="availability_status" class="form-control">
                    <?php foreach (['available', 'reserved', 'unavailable', 'maintenance'] as $st): ?>
                        <option value="<?= e($st) ?>" <?= (($editVehicle['availability_status'] ?? 'available') === $st) ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Transmission</label>
                <select name="transmission" class="form-control">
                    <option value="Manual" <?= (($editVehicle['transmission'] ?? '') === 'Manual') ? 'selected' : '' ?>>Manual</option>
                    <option value="Automatic" <?= (($editVehicle['transmission'] ?? '') === 'Automatic') ? 'selected' : '' ?>>Automatic</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Fuel Type</label>
                <select name="fuel_type" class="form-control">
                    <option value="Petrol" <?= (($editVehicle['fuel_type'] ?? '') === 'Petrol') ? 'selected' : '' ?>>Petrol</option>
                    <option value="Diesel" <?= (($editVehicle['fuel_type'] ?? '') === 'Diesel') ? 'selected' : '' ?>>Diesel</option>
                    <option value="Hybrid" <?= (($editVehicle['fuel_type'] ?? '') === 'Hybrid') ? 'selected' : '' ?>>Hybrid</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Seats</label>
                <input type="number" name="seats" class="form-control" value="<?= (int)($editVehicle['seats'] ?? 5) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Main Image (JPG/PNG/WEBP)</label>
                <input type="file" name="main_image" accept="image/jpeg,image/png,image/webp" class="form-control">
            </div>
        </div>
        <div class="grid-3" style="gap:1rem;margin-top:1rem;">
            <div class="form-group">
                <label class="form-label">Description (EN)</label>
                <textarea name="description_en" class="form-control"><?= e($editVehicle['description_en'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">Description (FR)</label>
                <textarea name="description_fr" class="form-control"><?= e($editVehicle['description_fr'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">Description (AR)</label>
                <textarea name="description_ar" class="form-control" dir="rtl"><?= e($editVehicle['description_ar'] ?? '') ?></textarea>
            </div>
        </div>
        <div style="display:flex;gap:1.5rem;margin-top:1rem;flex-wrap:wrap;">
            <label><input type="checkbox" name="air_conditioning" <?= (!isset($editVehicle) || (int)$editVehicle['air_conditioning'] === 1) ? 'checked' : '' ?>> Air Conditioning</label>
            <label><input type="checkbox" name="is_featured" <?= (!empty($editVehicle['is_featured'])) ? 'checked' : '' ?>> Featured on Homepage</label>
            <label><input type="checkbox" name="is_published" <?= (!isset($editVehicle) || (int)$editVehicle['is_published'] === 1) ? 'checked' : '' ?>> Published</label>
            <label><input type="checkbox" name="is_demo" <?= (!empty($editVehicle['is_demo'])) ? 'checked' : '' ?>> Label as DEMO</label>
        </div>
        <div style="margin-top:1.25rem;display:flex;gap:0.75rem;">
            <button type="submit" class="btn btn-primary"><?= $editVehicle ? 'Update Vehicle' : 'Add Vehicle' ?></button>
            <?php if ($editVehicle): ?><a href="/admin/cars" class="btn btn-ghost">Cancel Edit</a><?php endif; ?>
        </div>
    </form>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Vehicle</th>
                <th>Category</th>
                <th>Daily Price</th>
                <th>Status</th>
                <th>Visibility</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($vehicles as $v): ?>
                <tr>
                    <td>
                        <strong><?= e($v['name']) ?></strong>
                        <?php if ((int)$v['is_demo'] === 1): ?><span class="badge badge-demo">DEMO</span><?php endif; ?>
                        <br><small style="color:var(--text-secondary);"><?= e($v['brand'] . ' ' . $v['model'] . ' • ' . $v['year']) ?></small>
                    </td>
                    <td><?= e($v['category_name']) ?></td>
                    <td><?= e(formatPrice((float)$v['daily_price'], $v['currency'])) ?></td>
                    <td><span class="badge badge-gold"><?= e($v['availability_status']) ?></span></td>
                    <td><?= (int)$v['is_published'] === 1 ? 'Published' : 'Hidden' ?></td>
                    <td style="display:flex;gap:0.4rem;flex-wrap:wrap;">
                        <a href="/admin/cars?edit=<?= (int)$v['id'] ?>" class="btn btn-ghost btn-sm">Edit</a>
                        <form method="POST" action="/admin/cars" style="display:inline;">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="toggle_publish">
                            <input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
                            <button type="submit" class="btn btn-outline btn-sm"><?= (int)$v['is_published'] === 1 ? 'Hide' : 'Publish' ?></button>
                        </form>
                        <form method="POST" action="/admin/cars" style="display:inline;">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete_vehicle">
                            <input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete this vehicle?">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php renderAdminFooter(); ?>
