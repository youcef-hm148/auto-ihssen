<?php
declare(strict_types=1);

$admin = requireAdmin('bookings');
$pdo = getDB();
$error = '';
$success = '';

// CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="auto-ihssen-bookings-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Reference', 'Customer', 'Phone', 'Vehicle', 'Pickup', 'Return', 'Days', 'Total', 'Status', 'Created']);
    $rows = $pdo->query("
        SELECT b.reference_code, c.full_name, c.phone, v.name, b.pickup_date, b.return_date, b.estimated_days, b.estimated_total, b.status, b.created_at
        FROM bookings b
        JOIN customers c ON c.id = b.customer_id
        JOIN vehicles v ON v.id = b.vehicle_id
        ORDER BY b.created_at DESC
    ")->fetchAll(PDO::FETCH_NUM);
    foreach ($rows as $r) {
        fputcsv($out, $r);
    }
    fclose($out);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? null)) {
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $newStatus = (string)($_POST['status'] ?? '');
    $internalNotes = trim((string)($_POST['internal_notes'] ?? ''));
    $allowedStatuses = ['pending', 'confirmed', 'rejected', 'completed', 'cancelled'];

    if ($bookingId > 0 && in_array($newStatus, $allowedStatuses, true)) {
        try {
            $pdo->beginTransaction();
            $stmtB = $pdo->prepare('SELECT * FROM bookings WHERE id = ?');
            $stmtB->execute([$bookingId]);
            $b = $stmtB->fetch();

            if ($b) {
                if ($newStatus === 'confirmed') {
                    $stmtOverlap = $pdo->prepare("
                        SELECT COUNT(*) FROM bookings
                        WHERE vehicle_id = ? AND id != ? AND status = 'confirmed'
                          AND NOT (return_date <= ? OR pickup_date >= ?)
                    ");
                    $stmtOverlap->execute([(int)$b['vehicle_id'], $bookingId, $b['pickup_date'], $b['return_date']]);
                    if ((int)$stmtOverlap->fetchColumn() > 0) {
                        $pdo->rollBack();
                        $error = 'Cannot confirm: another confirmed booking overlaps these dates.';
                    }
                }
                if ($error === '') {
                    $pdo->prepare("UPDATE bookings SET status = ?, internal_notes = ?, updated_at = datetime('now') WHERE id = ?")
                        ->execute([$newStatus, $internalNotes, $bookingId]);
                    $pdo->commit();
                    logActivity((int)$admin['id'], 'booking_status_' . $newStatus, 'booking', $bookingId, $b['reference_code']);
                    $success = 'Booking updated to ' . $newStatus . '.';
                }
            } else {
                $pdo->rollBack();
            }
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'Update failed.';
        }
    }
}

$filterStatus = trim((string)($_GET['status'] ?? ''));
$search = trim((string)($_GET['q'] ?? ''));
$where = ['1=1'];
$params = [];
if ($filterStatus !== '') {
    $where[] = 'b.status = ?';
    $params[] = $filterStatus;
}
if ($search !== '') {
    $where[] = '(b.reference_code LIKE ? OR c.full_name LIKE ? OR c.phone LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like; $params[] = $like; $params[] = $like;
}

$stmt = $pdo->prepare("
    SELECT b.*, v.name AS vehicle_name, c.full_name AS customer_name, c.phone AS customer_phone, c.email AS customer_email
    FROM bookings b
    JOIN vehicles v ON v.id = b.vehicle_id
    JOIN customers c ON c.id = b.customer_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY b.created_at DESC
");
$stmt->execute($params);
$bookings = $stmt->fetchAll();

renderAdminHeader('Booking Management', $admin, 'bookings');
?>

<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

<form method="GET" action="/admin/bookings" class="card card-body" style="margin-bottom:1.5rem;display:flex;gap:1rem;flex-wrap:wrap;align-items:end;">
    <div class="form-group" style="flex:1;min-width:200px;">
        <label class="form-label">Search (Ref, Name, Phone)</label>
        <input type="text" name="q" value="<?= e($search) ?>" class="form-control">
    </div>
    <div class="form-group">
        <label class="form-label">Status</label>
        <select name="status" class="form-control">
            <option value="">All</option>
            <?php foreach (['pending', 'confirmed', 'rejected', 'completed', 'cancelled'] as $st): ?>
                <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    <a href="/admin/bookings?export=csv" class="btn btn-outline btn-sm">Export CSV</a>
</form>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Reference</th>
                <th>Customer</th>
                <th>Vehicle & Dates</th>
                <th>Total</th>
                <th>Status & Notes</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($bookings) === 0): ?>
                <tr><td colspan="5" style="color:var(--text-secondary);">No booking requests found.</td></tr>
            <?php else: ?>
                <?php foreach ($bookings as $b): ?>
                    <tr>
                        <td><strong><?= e($b['reference_code']) ?></strong><br><small style="color:var(--text-secondary);"><?= e($b['created_at']) ?></small></td>
                        <td><?= e($b['customer_name']) ?><br><small><?= e($b['customer_phone']) ?></small></td>
                        <td>
                            <?= e($b['vehicle_name']) ?><br>
                            <small style="color:var(--text-secondary);"><?= e($b['pickup_date']) ?> → <?= e($b['return_date']) ?> (<?= (int)$b['estimated_days'] ?>d)</small>
                        </td>
                        <td><?= e(formatPrice((float)$b['estimated_total'], $b['currency'])) ?></td>
                        <td>
                            <form method="POST" action="/admin/bookings" style="display:flex;gap:0.4rem;flex-wrap:wrap;align-items:center;">
                                <?= csrfField() ?>
                                <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                                <select name="status" class="form-control" style="width:auto;padding:0.4rem;">
                                    <?php foreach (['pending', 'confirmed', 'rejected', 'completed', 'cancelled'] as $st): ?>
                                        <option value="<?= e($st) ?>" <?= $b['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" name="internal_notes" value="<?= e($b['internal_notes'] ?? '') ?>" placeholder="Internal note" class="form-control" style="width:150px;padding:0.4rem;">
                                <button type="submit" class="btn btn-primary btn-sm">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php renderAdminFooter(); ?>
