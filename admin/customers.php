<?php
declare(strict_types=1);

$admin = requireAdmin('customers');
$pdo = getDB();
$search = trim((string)($_GET['q'] ?? ''));

$where = '1=1';
$params = [];
if ($search !== '') {
    $where = '(c.full_name LIKE ? OR c.phone LIKE ? OR c.email LIKE ?)';
    $like = '%' . $search . '%';
    $params = [$like, $like, $like];
}

$stmt = $pdo->prepare("
    SELECT c.*, COUNT(b.id) AS total_bookings, MAX(b.created_at) AS last_booking
    FROM customers c
    LEFT JOIN bookings b ON b.customer_id = c.id
    WHERE {$where}
    GROUP BY c.id
    ORDER BY c.created_at DESC
");
$stmt->execute($params);
$customers = $stmt->fetchAll();

renderAdminHeader('Customer Management', $admin, 'customers');
?>

<form method="GET" action="/admin/customers" class="card card-body" style="margin-bottom:1.5rem;display:flex;gap:1rem;align-items:end;flex-wrap:wrap;">
    <div class="form-group" style="flex:1;min-width:220px;">
        <label class="form-label">Search Customer</label>
        <input type="text" name="q" value="<?= e($search) ?>" class="form-control" placeholder="Name, phone, or email">
    </div>
    <button type="submit" class="btn btn-primary btn-sm">Search</button>
</form>

<div class="table-wrap">
    <table>
        <thead><tr><th>Full Name</th><th>Phone</th><th>Email</th><th>Bookings</th><th>Last Activity</th></tr></thead>
        <tbody>
            <?php if (count($customers) === 0): ?>
                <tr><td colspan="5" style="color:var(--text-secondary);">No customers recorded yet.</td></tr>
            <?php else: ?>
                <?php foreach ($customers as $c): ?>
                    <tr>
                        <td><strong><?= e($c['full_name']) ?></strong></td>
                        <td><?= e($c['phone']) ?></td>
                        <td><?= e($c['email'] ?: '—') ?></td>
                        <td><?= (int)$c['total_bookings'] ?></td>
                        <td><?= e($c['last_booking'] ?: $c['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php renderAdminFooter(); ?>
