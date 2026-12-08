<?php
declare(strict_types=1);

$pdo = getDB();
$showDemo = getSetting('show_demo_vehicles', '1') === '1';
$demoClause = $showDemo ? '' : ' AND is_demo = 0';

$vehicles = $pdo->query("SELECT * FROM vehicles WHERE is_published = 1 AND deleted_at IS NULL {$demoClause} ORDER BY is_featured DESC, name ASC")->fetchAll();

$selectedVehicleId = (int)($_POST['vehicle_id'] ?? $_GET['vehicle_id'] ?? 0);
$pickupDate = trim((string)($_POST['pickup_date'] ?? $_GET['pickup_date'] ?? ''));
$returnDate = trim((string)($_POST['return_date'] ?? $_GET['return_date'] ?? ''));
$pickupLocation = trim((string)($_POST['pickup_location'] ?? $_GET['pickup_location'] ?? 'Koléa, Tipaza'));
$returnLocation = trim((string)($_POST['return_location'] ?? $_GET['return_location'] ?? 'Koléa, Tipaza'));
$fullName = trim((string)($_POST['full_name'] ?? ''));
$phone = trim((string)($_POST['phone'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$notes = trim((string)($_POST['notes'] ?? ''));

$error = '';
$createdBooking = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = t('err_csrf');
    } elseif (!checkRateLimit('booking_submit', 8, 300)) {
        $error = 'Too many requests. Please wait a few minutes.';
    } elseif ($selectedVehicleId <= 0 || $pickupDate === '' || $returnDate === '' || $pickupLocation === '' || $returnLocation === '' || $fullName === '' || $phone === '') {
        $error = t('err_required');
    } elseif (!preg_match('/^[0-9+\-\s()]{8,20}$/', $phone)) {
        $error = t('err_phone');
    } else {
        $startTs = strtotime($pickupDate);
        $endTs = strtotime($returnDate);
        $todayTs = strtotime(date('Y-m-d'));

        if ($startTs === false || $endTs === false || $startTs < $todayTs || $endTs <= $startTs) {
            $error = t('err_dates');
        } else {
            try {
                $pdo->beginTransaction();

                $stmtV = $pdo->prepare("SELECT * FROM vehicles WHERE id = ? AND is_published = 1 AND deleted_at IS NULL {$demoClause}");
                $stmtV->execute([$selectedVehicleId]);
                $veh = $stmtV->fetch();

                if (!$veh || !in_array($veh['availability_status'], ['available', 'reserved'], true)) {
                    $pdo->rollBack();
                    $error = t('err_unavailable');
                } else {
                    // Prevent overlapping confirmed reservations
                    $stmtOverlap = $pdo->prepare("
                        SELECT COUNT(*) FROM bookings
                        WHERE vehicle_id = ?
                          AND status = 'confirmed'
                          AND NOT (return_date <= ? OR pickup_date >= ?)
                    ");
                    $stmtOverlap->execute([$selectedVehicleId, $pickupDate, $returnDate]);
                    if ((int)$stmtOverlap->fetchColumn() > 0) {
                        $pdo->rollBack();
                        $error = t('err_conflict');
                    } else {
                        // Prevent exact duplicate submission within 5 minutes
                        $stmtDup = $pdo->prepare("
                            SELECT b.reference_code FROM bookings b
                            JOIN customers c ON c.id = b.customer_id
                            WHERE b.vehicle_id = ? AND c.phone = ? AND b.pickup_date = ? AND b.return_date = ?
                              AND b.created_at >= datetime('now', '-5 minutes')
                            LIMIT 1
                        ");
                        $stmtDup->execute([$selectedVehicleId, $phone, $pickupDate, $returnDate]);
                        $dupRef = $stmtDup->fetchColumn();

                        if ($dupRef) {
                            $pdo->rollBack();
                            $createdBooking = [
                                'reference_code' => $dupRef,
                                'vehicle_name' => $veh['name'],
                                'pickup_date' => $pickupDate,
                                'return_date' => $returnDate,
                            ];
                        } else {
                            $days = max(1, (int)ceil(($endTs - $startTs) / 86400));
                            $daily = (float)$veh['daily_price'];
                            $weekly = (float)($veh['weekly_price'] ?? 0);
                            $total = $days * $daily;
                            if ($weekly > 0 && $days >= 7) {
                                $total = (floor($days / 7) * $weekly) + (($days % 7) * $daily);
                            }

                            $stmtCust = $pdo->prepare('INSERT INTO customers (full_name, phone, email) VALUES (?, ?, ?)');
                            $stmtCust->execute([$fullName, $phone, $email !== '' ? $email : null]);
                            $customerId = (int)$pdo->lastInsertId();

                            $ref = generateBookingRef();
                            $stmtBook = $pdo->prepare('
                                INSERT INTO bookings (
                                    reference_code, vehicle_id, customer_id,
                                    pickup_date, return_date, pickup_location, return_location,
                                    estimated_days, estimated_total, currency, status, customer_notes
                                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending", ?)
                            ');
                            $stmtBook->execute([
                                $ref, $selectedVehicleId, $customerId,
                                $pickupDate, $returnDate, $pickupLocation, $returnLocation,
                                $days, $total, $veh['currency'], $notes !== '' ? $notes : null,
                            ]);

                            $pdo->commit();
                            $createdBooking = [
                                'reference_code' => $ref,
                                'vehicle_name' => $veh['name'],
                                'pickup_date' => $pickupDate,
                                'return_date' => $returnDate,
                                'estimated_total' => $total,
                                'currency' => $veh['currency'],
                            ];
                        }
                    }
                }
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = 'An error occurred while processing your request.';
            }
        }
    }
}

$pageTitle = t('booking_title') . ' — ' . getSetting('business_name', 'AUTO IHSSEN');
$pageDesc = t('booking_subtitle');
require dirname(__DIR__) . '/includes/header.php';
?>

<section class="section">
    <div class="container" style="max-width: 820px;">
        <div class="section-header">
            <span class="section-eyebrow">AUTO IHSSEN</span>
            <h1 class="section-title"><?= e(t('booking_title')) ?></h1>
            <p class="section-subtitle"><?= e(t('booking_subtitle')) ?></p>
        </div>

        <div class="alert alert-info">
            <?= e(getSetting('booking_notice_' . getCurrentLang(), t('booking_subtitle'))) ?>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($createdBooking !== null): ?>
            <div class="card card-body" style="border-color: var(--success);">
                <span class="badge badge-available" style="margin-bottom: 1rem;">✓ <?= e(t('booking_success_title')) ?></span>
                <h2 style="margin:0 0 0.75rem; color: var(--ivory);"><?= e(t('booking_ref_label')) ?>: <span style="color:var(--gold);"><?= e($createdBooking['reference_code']) ?></span></h2>
                <p style="color:var(--text-secondary); margin-bottom:1.25rem;">
                    <?= e($createdBooking['vehicle_name']) ?> • <?= e($createdBooking['pickup_date']) ?> → <?= e($createdBooking['return_date']) ?>
                </p>
                <?php
                $waMsg = "Hello AUTO IHSSEN, I submitted booking request {$createdBooking['reference_code']} for {$createdBooking['vehicle_name']} ({$createdBooking['pickup_date']} to {$createdBooking['return_date']}).";
                $waUrl = getWhatsAppUrl($waMsg);
                ?>
                <div style="display:flex;gap:0.75rem;flex-wrap:wrap;">
                    <a href="/cars" class="btn btn-outline"><?= e(t('cta_explore')) ?></a>
                    <?php if ($waUrl): ?>
                        <a href="<?= e($waUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary">WhatsApp ↗</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <form id="booking-request-form" method="POST" action="/booking" class="card card-body">
                <?= csrfField() ?>
                <div class="grid-2" style="gap:1.15rem;">
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label class="form-label" for="b-vehicle"><?= e(t('booking_vehicle')) ?> *</label>
                        <select id="b-vehicle" name="vehicle_id" class="form-control" required>
                            <option value="">-- <?= e(t('booking_vehicle')) ?> --</option>
                            <?php foreach ($vehicles as $v): ?>
                                <option
                                    value="<?= (int)$v['id'] ?>"
                                    data-daily="<?= (float)$v['daily_price'] ?>"
                                    data-weekly="<?= (float)($v['weekly_price'] ?? 0) ?>"
                                    data-currency="<?= e($v['currency']) ?>"
                                    <?= $selectedVehicleId === (int)$v['id'] ? 'selected' : '' ?>
                                >
                                    <?= e($v['name']) ?> — <?= e(formatPrice((float)$v['daily_price'], $v['currency'])) ?> <?= e(t('per_day')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="b-pickup"><?= e(t('booking_pickup_date')) ?> *</label>
                        <input type="date" id="b-pickup" name="pickup_date" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= e($pickupDate) ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="b-return"><?= e(t('booking_return_date')) ?> *</label>
                        <input type="date" id="b-return" name="return_date" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= e($returnDate) ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="b-ploc"><?= e(t('booking_pickup_loc')) ?> *</label>
                        <input type="text" id="b-ploc" name="pickup_location" class="form-control" value="<?= e($pickupLocation) ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="b-rloc"><?= e(t('booking_return_loc')) ?> *</label>
                        <input type="text" id="b-rloc" name="return_location" class="form-control" value="<?= e($returnLocation) ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="b-name"><?= e(t('booking_name')) ?> *</label>
                        <input type="text" id="b-name" name="full_name" class="form-control" value="<?= e($fullName) ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="b-phone"><?= e(t('booking_phone')) ?> *</label>
                        <input type="tel" id="b-phone" name="phone" class="form-control" value="<?= e($phone) ?>" placeholder="+213 ..." required>
                    </div>

                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label class="form-label" for="b-email"><?= e(t('booking_email')) ?></label>
                        <input type="email" id="b-email" name="email" class="form-control" value="<?= e($email) ?>">
                    </div>

                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label class="form-label" for="b-notes"><?= e(t('booking_notes')) ?></label>
                        <textarea id="b-notes" name="notes" class="form-control"><?= e($notes) ?></textarea>
                    </div>
                </div>

                <div id="booking-price-estimate" class="alert alert-info" style="display:none; justify-content:space-between; align-items:center; margin-top:1.25rem;">
                    <span><?= e(t('booking_estimate_days')) ?>: <strong id="estimate-days">0</strong></span>
                    <span><?= e(t('booking_estimate_total')) ?>: <strong id="estimate-total" style="color:var(--gold);">0 DZD</strong></span>
                </div>

                <div style="margin-top: 1.5rem;">
                    <button type="submit" class="btn btn-primary" style="width: 100%;"><?= e(t('booking_submit')) ?></button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</section>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
