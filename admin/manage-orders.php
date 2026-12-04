<?php
declare(strict_types=1);

$pageTitle = 'Manage Orders | Admin Panel';
require_once __DIR__ . '/../includes/header.php';

$orderNotice = '';
$orderError = '';
$validStatuses = getOrderStatuses();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['order_action'] ?? '') === 'update_order_status') {
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $newStatus = trim((string) ($_POST['order_status'] ?? ''));

    if ($orderId <= 0 || !in_array($newStatus, $validStatuses, true)) {
        $orderError = 'Invalid order ID or order status selected.';
    } else {
        try {
            $pdo->beginTransaction();

            $updOrder = $pdo->prepare('UPDATE orders SET order_status = :status WHERE id = :id');
            $updOrder->execute([
                ':status' => $newStatus,
                ':id'     => $orderId,
            ]);

            if ($newStatus === 'Delivered') {
                $updPay = $pdo->prepare(
                    "UPDATE payments
                     SET payment_status = 'Paid', paid_at = COALESCE(paid_at, NOW())
                     WHERE order_id = :order_id"
                );
                $updPay->execute([':order_id' => $orderId]);
            }

            $pdo->commit();
            $orderNotice = 'Order #' . $orderId . ' updated to "' . $newStatus . '".';
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Order Status Update Error: ' . $e->getMessage());
            $orderError = 'Could not update order status.';
        }
    }
}

$filterStatus = trim((string) ($_GET['status'] ?? 'All'));
if ($filterStatus !== 'All' && !in_array($filterStatus, $validStatuses, true)) {
    $filterStatus = 'All';
}

if ($filterStatus === 'All') {
    $ordStmt = $pdo->query(
        'SELECT o.id, o.order_code, o.delivery_address, o.subtotal_pkr, o.delivery_fee_pkr,
                o.total_pkr, o.payment_method, o.order_status, o.notes, o.created_at,
                c.full_name, c.phone, c.email,
                p.payment_status
         FROM orders o
         INNER JOIN customers c ON o.customer_id = c.id
         LEFT JOIN payments p ON p.order_id = o.id
         ORDER BY o.id DESC'
    );
    $ordersList = $ordStmt->fetchAll();
} else {
    $ordStmt = $pdo->prepare(
        'SELECT o.id, o.order_code, o.delivery_address, o.subtotal_pkr, o.delivery_fee_pkr,
                o.total_pkr, o.payment_method, o.order_status, o.notes, o.created_at,
                c.full_name, c.phone, c.email,
                p.payment_status
         FROM orders o
         INNER JOIN customers c ON o.customer_id = c.id
         LEFT JOIN payments p ON p.order_id = o.id
         WHERE o.order_status = :status
         ORDER BY o.id DESC'
    );
    $ordStmt->execute([':status' => $filterStatus]);
    $ordersList = $ordStmt->fetchAll();
}

// Fetch line items for orders
$itemsByOrder = [];
if (!empty($ordersList)) {
    $orderIds = array_map(static fn($row) => (int) $row['id'], $ordersList);
    $ph = implode(',', array_fill(0, count($orderIds), '?'));
    $oiStmt = $pdo->prepare("SELECT order_id, item_name, unit_price_pkr, quantity, line_total_pkr FROM order_items WHERE order_id IN ($ph)");
    $oiStmt->execute($orderIds);
    foreach ($oiStmt->fetchAll() as $line) {
        $itemsByOrder[(int) $line['order_id']][] = $line;
    }
}
?>

<div class="admin-shell">
    <?php require_once __DIR__ . '/_admin_nav.php'; ?>

    <main class="admin-main">
        <div class="admin-top-bar">
            <div>
                <span class="section-eyebrow" style="margin-bottom: 2px;">Kitchen &amp; Delivery Queue</span>
                <h1 style="font-size: 2.2rem; margin: 0;">Manage Orders (<?= count($ordersList) ?>)</h1>
            </div>

            <form method="GET" action="manage-orders.php" style="display: flex; gap: 8px; align-items: center;">
                <select name="status" class="form-control" style="width: auto; padding: 8px 14px;" onchange="this.form.submit()">
                    <option value="All" <?= $filterStatus === 'All' ? 'selected' : '' ?>>All Statuses</option>
                    <?php foreach ($validStatuses as $st): ?>
                        <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <?php if ($orderNotice !== ''): ?>
            <div class="alert alert-success"><?= e($orderNotice) ?></div>
        <?php endif; ?>
        <?php if ($orderError !== ''): ?>
            <div class="alert alert-error"><?= e($orderError) ?></div>
        <?php endif; ?>

        <div class="data-table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order Code</th>
                        <th>Customer &amp; Address</th>
                        <th>Items Ordered</th>
                        <th>Total (PKR)</th>
                        <th>Status</th>
                        <th>Update Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($ordersList)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 28px; color: var(--ink-muted);">
                                No orders found for this filter.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($ordersList as $ord): ?>
                            <?php $oItems = $itemsByOrder[(int) $ord['id']] ?? []; ?>
                            <tr>
                                <td>
                                    <strong><?= e($ord['order_code']) ?></strong><br>
                                    <span style="font-size: 0.78rem; color: var(--ink-muted);"><?= e($ord['created_at']) ?></span><br>
                                    <span style="font-size: 0.78rem; color: var(--olive-dark);"><?= e($ord['payment_method']) ?> (<?= e($ord['payment_status'] ?? 'Pending') ?>)</span>
                                </td>
                                <td>
                                    <strong><?= e($ord['full_name']) ?></strong><br>
                                    <span style="font-size: 0.84rem;"><?= e($ord['phone']) ?></span><br>
                                    <span style="font-size: 0.82rem; color: var(--ink-muted);"><?= e($ord['delivery_address']) ?></span>
                                </td>
                                <td>
                                    <?php if (empty($oItems)): ?>
                                        <span style="color: var(--ink-muted); font-size: 0.84rem;">—</span>
                                    <?php else: ?>
                                        <ul style="margin: 0; padding-left: 16px; font-size: 0.84rem;">
                                            <?php foreach ($oItems as $li): ?>
                                                <li><?= (int) $li['quantity'] ?>&times; <?= e($li['item_name']) ?> (<?= formatPKR($li['line_total_pkr']) ?>)</li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= formatPKR($ord['total_pkr']) ?></strong></td>
                                <td>
                                    <span class="status-pill <?= e(getOrderStatusBadgeClass($ord['order_status'])) ?>">
                                        <?= e($ord['order_status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" action="manage-orders.php" style="display: flex; gap: 6px; align-items: center;">
                                        <input type="hidden" name="order_action" value="update_order_status">
                                        <input type="hidden" name="order_id" value="<?= (int) $ord['id'] ?>">
                                        <select name="order_status" class="form-control" style="padding: 6px 10px; font-size: 0.82rem; width: auto;">
                                            <?php foreach ($validStatuses as $st): ?>
                                                <option value="<?= e($st) ?>" <?= $ord['order_status'] === $st ? 'selected' : '' ?>>
                                                    <?= e($st) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-emerald btn-sm">Update</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>