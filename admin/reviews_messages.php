<?php
declare(strict_types=1);

function renderAdminReviews(): void
{
    $admin = requireAdmin('reviews');
    $pdo = getDB();
    $msg = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? null)) {
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'add_review') {
            $name = trim((string)($_POST['customer_name'] ?? ''));
            $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
            $comment = trim((string)($_POST['comment'] ?? ''));
            $source = trim((string)($_POST['source'] ?? 'Verified Client'));
            $approved = isset($_POST['is_approved']) ? 1 : 0;
            if ($name !== '' && $comment !== '') {
                $pdo->prepare('INSERT INTO reviews (customer_name, rating, comment, source, is_approved) VALUES (?, ?, ?, ?, ?)')->execute([$name, $rating, $comment, $source, $approved]);
                logActivity((int)$admin['id'], 'review_added', 'review', null, $name);
                $msg = 'Verified review saved.';
            }
        } elseif ($action === 'toggle_review') {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare('UPDATE reviews SET is_approved = CASE WHEN is_approved = 1 THEN 0 ELSE 1 END WHERE id = ?')->execute([$id]);
            $msg = 'Review visibility updated.';
        } elseif ($action === 'delete_review') {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare('DELETE FROM reviews WHERE id = ?')->execute([$id]);
            $msg = 'Review deleted.';
        }
    }

    $reviews = $pdo->query('SELECT * FROM reviews ORDER BY created_at DESC')->fetchAll();
    renderAdminHeader('Verified Reviews', $admin, 'reviews');
    ?>
    <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
    <form method="POST" action="/admin/reviews" class="card card-body" style="margin-bottom:2rem;">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="add_review">
        <div class="grid-3" style="gap:1rem;">
            <div class="form-group"><label class="form-label">Client Name</label><input type="text" name="customer_name" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Rating (1-5)</label><input type="number" name="rating" min="1" max="5" value="5" class="form-control"></div>
            <div class="form-group"><label class="form-label">Source (e.g., Google Maps)</label><input type="text" name="source" value="Google Maps" class="form-control"></div>
        </div>
        <div class="form-group" style="margin-top:1rem;"><label class="form-label">Verified Comment</label><textarea name="comment" class="form-control" required></textarea></div>
        <div style="margin-top:1rem;display:flex;gap:1rem;align-items:center;">
            <label><input type="checkbox" name="is_approved" checked> Publish on Website</label>
            <button type="submit" class="btn btn-primary btn-sm">Add Verified Review</button>
        </div>
    </form>

    <div class="table-wrap">
        <table>
            <thead><tr><th>Client</th><th>Rating</th><th>Comment</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if (count($reviews) === 0): ?>
                    <tr><td colspan="5" style="color:var(--text-secondary);">No verified reviews added yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($reviews as $r): ?>
                        <tr>
                            <td><?= e($r['customer_name']) ?><br><small style="color:var(--text-secondary);"><?= e($r['source']) ?></small></td>
                            <td style="color:var(--gold);"><?= (int)$r['rating'] ?>/5</td>
                            <td><?= e($r['comment']) ?></td>
                            <td><?= (int)$r['is_approved'] === 1 ? 'Published' : 'Hidden' ?></td>
                            <td style="display:flex;gap:0.4rem;">
                                <form method="POST" action="/admin/reviews">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="toggle_review">
                                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                    <button type="submit" class="btn btn-outline btn-sm"><?= (int)$r['is_approved'] === 1 ? 'Hide' : 'Approve' ?></button>
                                </form>
                                <form method="POST" action="/admin/reviews">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete_review">
                                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete review?">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
    renderAdminFooter();
}

function renderAdminMessages(): void
{
    $admin = requireAdmin('messages');
    $pdo = getDB();
    $msg = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? null)) {
        $id = (int)($_POST['id'] ?? 0);
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'mark_read') {
            $pdo->prepare("UPDATE contact_messages SET status = 'read' WHERE id = ?")->execute([$id]);
            $msg = 'Message marked as read.';
        } elseif ($action === 'archive') {
            $pdo->prepare("UPDATE contact_messages SET status = 'archived' WHERE id = ?")->execute([$id]);
            $msg = 'Message archived.';
        } elseif ($action === 'delete') {
            $pdo->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([$id]);
            $msg = 'Message deleted.';
        }
    }

    $messages = $pdo->query('SELECT * FROM contact_messages ORDER BY created_at DESC')->fetchAll();
    renderAdminHeader('Contact Messages', $admin, 'messages');
    ?>
    <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Sender</th><th>Subject & Message</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if (count($messages) === 0): ?>
                    <tr><td colspan="4" style="color:var(--text-secondary);">No messages received yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($messages as $m): ?>
                        <tr>
                            <td><?= e($m['full_name']) ?><br><small><?= e($m['phone']) ?></small><br><small style="color:var(--text-secondary);"><?= e($m['email'] ?? '') ?></small></td>
                            <td><strong><?= e($m['subject'] ?: 'General') ?></strong><br><?= nl2br(e($m['message'])) ?></td>
                            <td><span class="badge badge-gold"><?= e($m['status']) ?></span></td>
                            <td style="display:flex;gap:0.4rem;flex-wrap:wrap;">
                                <form method="POST" action="/admin/messages">
                                    <?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><input type="hidden" name="action" value="mark_read">
                                    <button type="submit" class="btn btn-outline btn-sm">Read</button>
                                </form>
                                <form method="POST" action="/admin/messages">
                                    <?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><input type="hidden" name="action" value="archive">
                                    <button type="submit" class="btn btn-ghost btn-sm">Archive</button>
                                </form>
                                <form method="POST" action="/admin/messages">
                                    <?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><input type="hidden" name="action" value="delete">
                                    <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete message?">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
    renderAdminFooter();
}
