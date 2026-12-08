<?php
declare(strict_types=1);

$admin = requireAdmin();
$pdo = getDB();

$totalVehicles = (int)$pdo->query("SELECT COUNT(*) FROM vehicles WHERE deleted_at IS NULL")->fetchColumn();
$availableVehicles = (int)$pdo->query("SELECT COUNT(*) FROM vehicles WHERE deleted_at IS NULL AND availability_status = 'available'")->fetchColumn();
$reservedVehicles = (int)$pdo->query("SELECT COUNT(*) FROM vehicles WHERE deleted_at IS NULL AND availability_status = 'reserved'")->fetchColumn();
$pendingBookings = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn();
$confirmedBookings = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed'")->fetchColumn();
$completedBookings = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'completed'")->fetchColumn();
$totalCustomers = (int)$pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$unreadMessages = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'unread'")->fetchColumn();

$recentBookings = $pdo->query("
    SELECT b.*, v.name AS vehicle_name, c.full_name AS customer_name, c.phone AS customer_phone
    FROM bookings b
    JOIN vehicles v ON v.id = b.vehicle_id
    JOIN customers c ON c.id = b.customer_id
    ORDER BY b.created_at DESC
    LIMIT 6
")->fetchAll();

$recentMessages = $pdo->query("SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 5")->fetchAll();

renderAdminHeader('Dashboard Overview', $admin, 'dashboard');
?>

<div class="grid-4" style="margin-bottom: 2rem;">
    <div class="card card-body">
        <div style="color:var(--text-secondary);font-size:0.85rem;">Total Vehicles</div>
        <div class="price-tag" style="font-size:2rem;"><?= $totalVehicles ?></div>
        <div style="font-size:0.8rem;color:var(--success);"><?= $availableVehicles ?> available • <?= $reservedVehicles ?> reserved</div>
    </div>
    <div class="card card-body">
        <div style="color:var(--text-secondary);font-size:0.85rem;">Pending Bookings</div>
        <div class="price-tag" style="font-size:2rem;"><?= $pendingBookings ?></div>
        <div style="font-size:0.8rem;color:var(--text-secondary);"><?= $confirmedBookings ?> confirmed</div>
    </div>
    <div class="card card-body">
        <div style="color:var(--text-secondary);font-size:0.85rem;">Completed Rentals</div>
        <div class="price-tag" style="font-size:2rem;"><?= $completedBookings ?></div>
        <div style="font-size:0.8rem;color:var(--text-secondary);"><?= $totalCustomers ?> total customers</div>
    </div>
    <div class="card card-body">
        <div style="color:var(--text-secondary);font-size:0.85rem;">Unread Messages</div>
        <div class="price-tag" style="font-size:2rem;"><?= $unreadMessages ?></div>
        <div style="font-size:0.8rem;color:var(--gold);"><a href="/admin/messages">View Inbox →</a></div>
    </div>
</div>

<div class="grid-2" style="align-items:start;">
    <div>
        <h2 style="font-size:1.25rem;color:var(--ivory);margin:0 0 1rem;">Recent Reservation Requests</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Ref</th>
                        <th>Customer</th>
                        <th>Vehicle</th>
                        <th>Dates</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($recentBookings) === 0): ?>
                        <tr><td colspan="5" style="color:var(--text-secondary);">No reservations yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentBookings as $b): ?>
                            <tr>
                                <td><a href="/admin/bookings" style="color:var(--gold);"><?= e($b['reference_code']) ?></a></td>
                                <td><?= e($b['customer_name']) ?><br><small style="color:var(--text-secondary);"><?= e($b['customer_phone']) ?></small></td>
                                <td><?= e($b['vehicle_name']) ?></td>
                                <td><?= e($b['pickup_date']) ?> → <?= e($b['return_date']) ?></td>
                                <td><span class="badge badge-gold"><?= e($b['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div>
        <h2 style="font-size:1.25rem;color:var(--ivory);margin:0 0 1rem;">Recent Contact Messages</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Sender</th>
                        <th>Subject</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($recentMessages) === 0): ?>
                        <tr><td colspan="3" style="color:var(--text-secondary);">No messages yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentMessages as $m): ?>
                            <tr>
                                <td><?= e($m['full_name']) ?><br><small style="color:var(--text-secondary);"><?= e($m['phone']) ?></small></td>
                                <td><?= e($m['subject'] ?: 'General Inquiry') ?></td>
                                <td><span class="badge badge-gold"><?= e($m['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php renderAdminFooter(); ?>
