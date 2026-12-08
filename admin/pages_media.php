<?php
declare(strict_types=1);

function renderAdminPages(): void
{
    $admin = requireAdmin('pages');
    $pdo = getDB();
    $msg = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? null)) {
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'save_page') {
            $slug = (string)($_POST['slug'] ?? '');
            $pdo->prepare("UPDATE pages SET title_en=?, title_fr=?, title_ar=?, content_en=?, content_fr=?, content_ar=?, updated_at=datetime('now') WHERE slug=?")
                ->execute([
                    $_POST['title_en'] ?? '', $_POST['title_fr'] ?? '', $_POST['title_ar'] ?? '',
                    $_POST['content_en'] ?? '', $_POST['content_fr'] ?? '', $_POST['content_ar'] ?? '',
                    $slug
                ]);
            logActivity((int)$admin['id'], 'page_updated', 'page', null, $slug);
            $msg = 'Page content updated.';
        } elseif ($action === 'toggle_service') {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare('UPDATE services SET is_enabled = CASE WHEN is_enabled = 1 THEN 0 ELSE 1 END WHERE id = ?')->execute([$id]);
            $msg = 'Service visibility updated.';
        } elseif ($action === 'toggle_faq') {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare('UPDATE faqs SET is_published = CASE WHEN is_published = 1 THEN 0 ELSE 1 END WHERE id = ?')->execute([$id]);
            $msg = 'FAQ visibility updated.';
        }
    }

    $pages = $pdo->query('SELECT * FROM pages')->fetchAll();
    $services = $pdo->query('SELECT * FROM services ORDER BY sort_order ASC')->fetchAll();
    $faqs = $pdo->query('SELECT * FROM faqs ORDER BY sort_order ASC')->fetchAll();

    renderAdminHeader('Pages, Services & FAQ', $admin, 'pages');
    ?>
    <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>

    <h2 style="color:var(--gold);font-size:1.2rem;margin-bottom:1rem;">Services (Disabled by default until confirmed)</h2>
    <div class="table-wrap" style="margin-bottom:2rem;">
        <table>
            <thead><tr><th>Service</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($services as $s): ?>
                    <tr>
                        <td><?= e($s['title_en']) ?> / <?= e($s['title_fr']) ?></td>
                        <td><?= (int)$s['is_enabled'] === 1 ? 'Enabled' : 'Disabled' ?></td>
                        <td>
                            <form method="POST" action="/admin/pages">
                                <?= csrfField() ?><input type="hidden" name="action" value="toggle_service"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                <button type="submit" class="btn btn-outline btn-sm"><?= (int)$s['is_enabled'] === 1 ? 'Disable' : 'Enable' ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <h2 style="color:var(--gold);font-size:1.2rem;margin-bottom:1rem;">FAQs</h2>
    <div class="table-wrap" style="margin-bottom:2rem;">
        <table>
            <thead><tr><th>Question</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($faqs as $f): ?>
                    <tr>
                        <td><?= e($f['question_en']) ?></td>
                        <td><?= (int)$f['is_published'] === 1 ? 'Published' : 'Draft' ?></td>
                        <td>
                            <form method="POST" action="/admin/pages">
                                <?= csrfField() ?><input type="hidden" name="action" value="toggle_faq"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
                                <button type="submit" class="btn btn-outline btn-sm"><?= (int)$f['is_published'] === 1 ? 'Unpublish' : 'Publish' ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <h2 style="color:var(--gold);font-size:1.2rem;margin-bottom:1rem;">Editable Pages</h2>
    <?php foreach ($pages as $p): ?>
        <form method="POST" action="/admin/pages" class="card card-body" style="margin-bottom:1.25rem;">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="save_page">
            <input type="hidden" name="slug" value="<?= e($p['slug']) ?>">
            <h3 style="margin:0 0 1rem;color:var(--ivory);">/<?= e($p['slug']) ?></h3>
            <div class="grid-3" style="gap:1rem;">
                <div class="form-group"><label class="form-label">Title (EN)</label><input type="text" name="title_en" value="<?= e($p['title_en']) ?>" class="form-control"></div>
                <div class="form-group"><label class="form-label">Title (FR)</label><input type="text" name="title_fr" value="<?= e($p['title_fr']) ?>" class="form-control"></div>
                <div class="form-group"><label class="form-label">Title (AR)</label><input type="text" name="title_ar" value="<?= e($p['title_ar']) ?>" class="form-control" dir="rtl"></div>
                <div class="form-group"><label class="form-label">Content (EN)</label><textarea name="content_en" class="form-control"><?= e($p['content_en']) ?></textarea></div>
                <div class="form-group"><label class="form-label">Content (FR)</label><textarea name="content_fr" class="form-control"><?= e($p['content_fr']) ?></textarea></div>
                <div class="form-group"><label class="form-label">Content (AR)</label><textarea name="content_ar" class="form-control" dir="rtl"><?= e($p['content_ar']) ?></textarea></div>
            </div>
            <button type="submit" class="btn btn-primary btn-sm" style="margin-top:1rem;">Save /<?= e($p['slug']) ?></button>
        </form>
    <?php endforeach; ?>
    <?php
    renderAdminFooter();
}

function renderAdminMedia(): void
{
    $admin = requireAdmin('media');
    $pdo = getDB();
    $error = '';
    $msg = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? null)) {
        if (!empty($_FILES['media_file']['name'])) {
            $path = handleSecureImageUpload($_FILES['media_file'], $error);
            if ($path) {
                logActivity((int)$admin['id'], 'media_uploaded', 'media', null, $path);
                $msg = 'Image uploaded: ' . $path;
            }
        }
    }

    $assets = $pdo->query('SELECT * FROM media_assets ORDER BY created_at DESC')->fetchAll();
    renderAdminHeader('Media Library', $admin, 'media');
    ?>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>

    <form method="POST" action="/admin/media" enctype="multipart/form-data" class="card card-body" style="margin-bottom:2rem;display:flex;gap:1rem;align-items:end;flex-wrap:wrap;">
        <?= csrfField() ?>
        <div class="form-group" style="flex:1;">
            <label class="form-label">Upload Image (JPG, PNG, WEBP, max 5MB)</label>
            <input type="file" name="media_file" accept="image/jpeg,image/png,image/webp" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary">Upload</button>
    </form>

    <div class="grid-4">
        <?php foreach ($assets as $a): ?>
            <div class="card">
                <img src="<?= e($a['file_path']) ?>" alt="" style="aspect-ratio:16/10;width:100%;object-fit:cover;">
                <div class="card-body" style="padding:0.75rem;">
                    <code style="font-size:0.75rem;word-break:break-all;"><?= e($a['file_path']) ?></code>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
    renderAdminFooter();
}
