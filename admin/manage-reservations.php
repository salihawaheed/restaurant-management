<?php
declare(strict_types=1);

$pageTitle = 'Manage Reservations & Tables | Admin Panel';
require_once __DIR__ . '/../includes/header.php';

$resNotice = '';
$resError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resAction = (string) ($_POST['res_action'] ?? '');

    if ($resAction === 'update_reservation_status') {
        $resId = (int) ($_POST['reservation_id'] ?? 0);
        $newResStatus = trim((string) ($_POST['res_status'] ?? ''));
        $allowedRes = ['Pending', 'Confirmed', 'Cancelled', 'Completed'];

        if ($resId > 0 && in_array($newResStatus, $allowedRes, true)) {
            try {
                $stmt = $pdo->prepare('UPDATE reservations SET status = :status WHERE id = :id');
                $stmt->execute([':status' => $newResStatus, ':id' => $resId]);
                $resNotice = 'Reservation #' . $resId . ' status updated to ' . $newResStatus . '.';
            } catch (PDOException $e) {
                error_log('Update Reservation Error: ' . $e->getMessage());
                $resError = 'Could not update reservation status.';
            }
        }
    } elseif ($resAction === 'update_table_status') {
        $tableId = (int) ($_POST['table_id'] ?? 0);
        $newTableStatus = trim((string) ($_POST['table_status'] ?? ''));
        $allowedTable = ['Available', 'Reserved', 'Maintenance'];

        if ($tableId > 0 && in_array($newTableStatus, $allowedTable, true)) {
            try {
                $stmt = $pdo->prepare('UPDATE restaurant_tables SET status = :status WHERE id = :id');
                $stmt->execute([':status' => $newTableStatus, ':id' => $tableId]);
                $resNotice = 'Table availability updated to ' . $newTableStatus . '.';
            } catch (PDOException $e) {
                error_log('Update Table Status Error: ' . $e->getMessage());
                $resError = 'Could not update table status.';
            }
        }
    }
}

$reservationsList = $pdo->query(
    'SELECT r.id, r.reservation_code, r.booking_date, r.booking_time, r.guests_count,
            r.special_requests, r.status,
            c.full_name, c.phone, c.email,
            t.table_number, t.area_name
     FROM reservations r
     INNER JOIN customers c ON r.customer_id = c.id
     INNER JOIN restaurant_tables t ON r.table_id = t.id
     ORDER BY r.booking_date DESC, r.booking_time DESC, r.id DESC'
)->fetchAll();

$tablesList = $pdo->query(
    'SELECT id, table_number, area_name, seating_capacity, status, description
     FROM restaurant_tables
     ORDER BY id ASC'
)->fetchAll();
?>

<div class="admin-shell">
    <?php require_once __DIR__ . '/_admin_nav.php'; ?>

    <main class="admin-main">
        <div class="admin-top-bar">
            <div>
                <span class="section-eyebrow" style="margin-bottom: 2px;">Dining Room Operations</span>
                <h1 style="font-size: 2.2rem; margin: 0;">Manage Reservations &amp; Tables</h1>
            </div>
            <a href="../reservation.php" class="btn btn-outline-emerald btn-sm">Public Booking Page</a>
        </div>

        <?php if ($resNotice !== ''): ?>
            <div class="alert alert-success"><?= e($resNotice) ?></div>
        <?php endif; ?>
        <?php if ($resError !== ''): ?>
            <div class="alert alert-error"><?= e($resError) ?></div>
        <?php endif; ?>

        <!-- Reservations Table -->
        <div class="form-panel" style="margin-bottom: 30px;">
            <h2 style="font-size: 1.7rem; margin-bottom: 14px;">Table Reservations (<?= count($reservationsList) ?>)</h2>
            <div class="data-table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Guest</th>
                            <th>Table &amp; Zone</th>
                            <th>Date &amp; Time</th>
                            <th>Guests</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reservationsList)): ?>
                            <tr><td colspan="7" style="text-align: center; color: var(--ink-muted); padding: 24px;">No reservations recorded yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($reservationsList as $r): ?>
                                <tr>
                                    <td><strong><?= e($r['reservation_code']) ?></strong></td>
                                    <td>
                                        <strong><?= e($r['full_name']) ?></strong><br>
                                        <span style="font-size: 0.82rem; color: var(--ink-muted);"><?= e($r['phone']) ?> &bull; <?= e($r['email']) ?></span>
                                    </td>
                                    <td><strong><?= e($r['table_number']) ?></strong> (<?= e($r['area_name']) ?>)</td>
                                    <td><?= e($r['booking_date']) ?> at <?= e(substr((string) $r['booking_time'], 0, 5)) ?></td>
                                    <td><?= (int) $r['guests_count'] ?></td>
                                    <td>
                                        <span class="status-pill <?= e(getOrderStatusBadgeClass($r['status'] === 'Cancelled' ? 'Cancelled' : ($r['status'] === 'Confirmed' ? 'Confirmed' : 'Pending'))) ?>">
                                            <?= e($r['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form method="POST" action="manage-reservations.php" style="display: flex; gap: 6px;">
                                            <input type="hidden" name="res_action" value="update_reservation_status">
                                            <input type="hidden" name="reservation_id" value="<?= (int) $r['id'] ?>">
                                            <button type="submit" name="res_status" value="Confirmed" class="btn btn-emerald btn-sm">Confirm</button>
                                            <button type="submit" name="res_status" value="Cancelled" class="btn btn-sm" style="background: var(--terracotta-soft); color: var(--terracotta-hover); border: 1px solid #DDA594;">Reject</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Restaurant Tables Availability Management -->
        <div class="form-panel">
            <h2 style="font-size: 1.7rem; margin-bottom: 14px;">Restaurant Tables Availability</h2>
            <div class="data-table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Table</th>
                            <th>Dining Area</th>
                            <th>Capacity</th>
                            <th>Current State</th>
                            <th>Update Availability</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tablesList as $t): ?>
                            <tr>
                                <td><strong><?= e($t['table_number']) ?></strong></td>
                                <td><?= e($t['area_name']) ?></td>
                                <td><?= (int) $t['seating_capacity'] ?> Guests</td>
                                <td><strong><?= e($t['status']) ?></strong></td>
                                <td>
                                    <form method="POST" action="manage-reservations.php" style="display: flex; gap: 8px; align-items: center;">
                                        <input type="hidden" name="res_action" value="update_table_status">
                                        <input type="hidden" name="table_id" value="<?= (int) $t['id'] ?>">
                                        <select name="table_status" class="form-control" style="padding: 6px 10px; font-size: 0.82rem; width: auto;">
                                            <option value="Available" <?= $t['status'] === 'Available' ? 'selected' : '' ?>>Available</option>
                                            <option value="Reserved" <?= $t['status'] === 'Reserved' ? 'selected' : '' ?>>Reserved</option>
                                            <option value="Maintenance" <?= $t['status'] === 'Maintenance' ? 'selected' : '' ?>>Maintenance</option>
                                        </select>
                                        <button type="submit" class="btn btn-olive btn-sm">Save</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>