<?php
declare(strict_types=1);

$pageTitle = 'Manage Customers | Admin Panel';
require_once __DIR__ . '/../includes/header.php';

$customersStmt = $pdo->query(
    "SELECT c.id, c.full_name, c.email, c.phone, c.delivery_address, c.created_at,
            COUNT(DISTINCT o.id) AS orders_count,
            COALESCE(SUM(CASE WHEN o.order_status != 'Cancelled' THEN o.total_pkr ELSE 0 END), 0) AS total_spent_pkr,
            COUNT(DISTINCT r.id) AS reservations_count
     FROM customers c
     LEFT JOIN orders o ON o.customer_id = c.id
     LEFT JOIN reservations r ON r.customer_id = c.id
     GROUP BY c.id, c.full_name, c.email, c.phone, c.delivery_address, c.created_at
     ORDER BY c.id DESC"
);
$customers = $customersStmt->fetchAll();

// Optional order history drilldown for selected customer
$selectedCustomerId = (int) ($_GET['customer_id'] ?? 0);
$customerOrders = [];
$selectedCustomerRow = null;

if ($selectedCustomerId > 0) {
    foreach ($customers as $cRow) {
        if ((int) $cRow['id'] === $selectedCustomerId) {
            $selectedCustomerRow = $cRow;
            break;
        }
    }
    if ($selectedCustomerRow) {
        $coStmt = $pdo->prepare(
            'SELECT order_code, total_pkr, payment_method, order_status, delivery_address, created_at
             FROM orders
             WHERE customer_id = :cid
             ORDER BY id DESC'
        );
        $coStmt->execute([':cid' => $selectedCustomerId]);
        $customerOrders = $coStmt->fetchAll();
    }
}
?>

<div class="admin-shell">
    <?php require_once __DIR__ . '/_admin_nav.php'; ?>

    <main class="admin-main">
        <div class="admin-top-bar">
            <div>
                <span class="section-eyebrow" style="margin-bottom: 2px;">Guest Directory</span>
                <h1 style="font-size: 2.2rem; margin: 0;">Manage Customers (<?= count($customers) ?>)</h1>
            </div>
        </div>

        <?php if ($selectedCustomerRow): ?>
            <div class="form-panel" style="margin-bottom: 28px; border-left: 5px solid var(--olive);">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 14px;">
                    <div>
                        <span class="section-eyebrow" style="margin-bottom: 2px;">Order History</span>
                        <h2 style="font-size: 1.65rem; margin: 0;"><?= e($selectedCustomerRow['full_name']) ?> (<?= e($selectedCustomerRow['phone']) ?>)</h2>
                    </div>
                    <a href="manage-customers.php" class="btn btn-outline-emerald btn-sm">Close History</a>
                </div>

                <div class="data-table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Order Code</th>
                                <th>Date</th>
                                <th>Delivery Address</th>
                                <th>Total (PKR)</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($customerOrders)): ?>
                                <tr><td colspan="5" style="text-align: center; color: var(--ink-muted);">No orders placed by this customer yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($customerOrders as $co): ?>
                                    <tr>
                                        <td><strong><?= e($co['order_code']) ?></strong></td>
                                        <td><?= e($co['created_at']) ?></td>
                                        <td><?= e($co['delivery_address']) ?></td>
                                        <td><?= formatPKR($co['total_pkr']) ?></td>
                                        <td><span class="status-pill <?= e(getOrderStatusBadgeClass($co['order_status'])) ?>"><?= e($co['order_status']) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <div class="form-panel">
            <h2 style="font-size: 1.7rem; margin-bottom: 14px;">Customer Records</h2>
            <div class="data-table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer Name</th>
                            <th>Contact</th>
                            <th>Orders</th>
                            <th>Reservations</th>
                            <th>Total Spent</th>
                            <th>History</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($customers)): ?>
                            <tr><td colspan="7" style="text-align: center; color: var(--ink-muted); padding: 24px;">No customers registered yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($customers as $c): ?>
                                <tr>
                                    <td>#<?= (int) $c['id'] ?></td>
                                    <td>
                                        <strong><?= e($c['full_name']) ?></strong><br>
                                        <span style="font-size: 0.8rem; color: var(--ink-muted);"><?= e($c['delivery_address'] ?: 'No delivery address on file') ?></span>
                                    </td>
                                    <td>
                                        <?= e($c['phone']) ?><br>
                                        <span style="font-size: 0.82rem; color: var(--ink-muted);"><?= e($c['email']) ?></span>
                                    </td>
                                    <td><?= (int) $c['orders_count'] ?></td>
                                    <td><?= (int) $c['reservations_count'] ?></td>
                                    <td><strong><?= formatPKR($c['total_spent_pkr']) ?></strong></td>
                                    <td>
                                        <a href="manage-customers.php?customer_id=<?= (int) $c['id'] ?>" class="btn btn-emerald btn-sm">View Orders</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>