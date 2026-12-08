<?php
declare(strict_types=1);

$admin = requireAdmin('categories');
$pdo = getDB();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? null)) {
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'add_category') {
        $en = trim((string)($_POST['name_en'] ?? ''));
        $fr = trim((string)($_POST['name_fr'] ?? $en));
        $ar = trim((string)($_POST['name_ar'] ?? $en));
        if ($en !== '') {
            $slug = slugify($en);
            $pdo->prepare('INSERT OR IGNORE INTO vehicle_categories (name_en, name_fr, name_ar, slug, is_enabled) VALUES (?, ?, ?, ?, 1)')->execute([$en, $fr, $ar, $slug]);
            logActivity((int)$admin['id'], 'category_created', 'category', null, $en);
            $msg = 'Category added.';
        }
    } elseif ($action === 'toggle_category') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE vehicle_categories SET is_enabled = CASE WHEN is_enabled = 1 THEN 0 ELSE 1 END WHERE id = ?')->execute([$id]);
        $msg = 'Category status updated.';
    }
}

$categories = $pdo->query('SELECT * FROM vehicle_categories ORDER BY sort_order ASC, id ASC')->fetchAll();
renderAdminHeader('Category Management', $admin, 'categories');
?>

<?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>

<form method="POST" action="/admin/categories" class="card card-body" style="margin-bottom:2rem;">
    <?= csrfField() ?>
    <input type="hidden" name="action" value="add_category">
    <div class="grid-4" style="align-items:end;">
        <div class="form-group"><label class="form-label">Name (EN)</label><input type="text" name="name_en" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Name (FR)</label><input type="text" name="name_fr" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Name (AR)</label><input type="text" name="name_ar" class="form-control" dir="rtl" required></div>
        <button type="submit" class="btn btn-primary">Add Category</button>
    </div>
</form>

<div class="table-wrap">
    <table>
        <thead><tr><th>EN</th><th>FR</th><th>AR</th><th>Slug</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
            <?php foreach ($categories as $c): ?>
                <tr>
                    <td><?= e($c['name_en']) ?></td>
                    <td><?= e($c['name_fr']) ?></td>
                    <td><?= e($c['name_ar']) ?></td>
                    <td><code><?= e($c['slug']) ?></code></td>
                    <td><?= (int)$c['is_enabled'] === 1 ? 'Enabled' : 'Disabled' ?></td>
                    <td>
                        <form method="POST" action="/admin/categories" style="display:inline;">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="toggle_category">
                            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                            <button type="submit" class="btn btn-outline btn-sm"><?= (int)$c['is_enabled'] === 1 ? 'Disable' : 'Enable' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php renderAdminFooter(); ?>
