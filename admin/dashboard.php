<?php
declare(strict_types=1);

$pageTitle = 'Admin Dashboard & Reports | Zayvora';
require_once __DIR__ . '/../includes/header.php';

$statusNotice = '';
$statusError = '';

// Quick toggle Special Offer flag on a dish
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['admin_action'] ?? '') === 'toggle_special_offer') {
    $itemId = (int) ($_POST['item_id'] ?? 0);
    $newOffer = ((int) ($_POST['is_special_offer'] ?? 0)) === 1 ? 1 : 0;
    $badgeText = trim((string) ($_POST['special_badge'] ?? ''));

    if ($itemId > 0) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE menu_items
                 SET is_special_offer = :offer,
                     special_badge = :badge
                 WHERE id = :id'
            );
            $stmt->execute([
                ':offer' => $newOffer,
                ':badge' => $newOffer === 1 ? ($badgeText !== '' ? $badgeText : 'House Offer') : null,
                ':id'    => $itemId,
            ]);
            $statusNotice = 'Special offer status updated in MySQL.';
        } catch (PDOException $e) {
            error_log('Dashboard Special Offer Update Error: ' . $e->getMessage());
            $statusError = 'Failed to update special offer.';
        }
    }
}

// KPI Aggregates
$totalOrders = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$totalReservations = (int) $pdo->query('SELECT COUNT(*) FROM reservations')->fetchColumn();
$totalCustomers = (int) $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
$totalMenuItems = (int) $pdo->query('SELECT COUNT(*) FROM menu_items')->fetchColumn();

$totalRevenue = (float) $pdo->query(
    "SELECT COALESCE(SUM(total_pkr), 0)
     FROM orders
     WHERE order_status != 'Cancelled'"
)->fetchColumn();

// Daily Orders Report (last 10 days)
$dailyOrdersStmt = $pdo->query(
    "SELECT DATE(created_at) AS order_day,
            COUNT(*) AS order_count,
            COALESCE(SUM(CASE WHEN order_status != 'Cancelled' THEN total_pkr ELSE 0 END), 0) AS day_revenue
     FROM orders
     GROUP BY DATE(created_at)
     ORDER BY order_day DESC
     LIMIT 10"
);
$dailyOrdersReport = $dailyOrdersStmt->fetchAll();

// Monthly Sales & Revenue Report (last 12 months)
$monthlySalesStmt = $pdo->query(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month_key,
            DATE_FORMAT(created_at, '%M %Y') AS month_label,
            COUNT(*) AS order_count,
            COALESCE(SUM(CASE WHEN order_status != 'Cancelled' THEN total_pkr ELSE 0 END), 0) AS month_revenue
     FROM orders
     GROUP BY DATE_FORMAT(created_at, '%Y-%m'), DATE_FORMAT(created_at, '%M %Y')
     ORDER BY month_key DESC
     LIMIT 12"
);
$monthlySalesReport = $monthlySalesStmt->fetchAll();

// Special Offers management list
$specialItemsStmt = $pdo->query(
    'SELECT m.id, m.name, m.price_pkr, m.is_special_offer, m.special_badge, c.name AS category_name
     FROM menu_items m
     INNER JOIN categories c ON m.category_id = c.id
     ORDER BY m.is_special_offer DESC, m.id ASC
     LIMIT 12'
);
$specialItems = $specialItemsStmt->fetchAll();
?>

<div class="admin-shell">
    <?php require_once __DIR__ . '/_admin_nav.php'; ?>

    <main class="admin-main">
        <div class="admin-top-bar">
            <div>
                <span class="section-eyebrow" style="margin-bottom: 2px;">Executive Summary</span>
                <h1 style="font-size: 2.2rem; margin: 0;">Restaurant Dashboard &amp; Reports</h1>
            </div>
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <a href="manage-menu.php" class="btn btn-emerald btn-sm">+ Add Dish</a>
                <a href="manage-orders.php" class="btn btn-primary btn-sm">View Orders</a>
            </div>
        </div>

        <?php if ($statusNotice !== ''): ?>
            <div class="alert alert-success"><?= e($statusNotice) ?></div>
        <?php endif; ?>
        <?php if ($statusError !== ''): ?>
            <div class="alert alert-error"><?= e($statusError) ?></div>
        <?php endif; ?>

        <!-- 5 Core KPI Cards -->
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-label">Total Orders</div>
                <div class="kpi-value"><?= $totalOrders ?></div>
            </div>
            <div class="kpi-card accent-olive">
                <div class="kpi-label">Total Reservations</div>
                <div class="kpi-value"><?= $totalReservations ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Total Customers</div>
                <div class="kpi-value"><?= $totalCustomers ?></div>
            </div>
            <div class="kpi-card accent-olive">
                <div class="kpi-label">Total Menu Items</div>
                <div class="kpi-value"><?= $totalMenuItems ?></div>
            </div>
            <div class="kpi-card accent-terracotta">
                <div class="kpi-label">Total Revenue</div>
                <div class="kpi-value" style="font-size: 1.45rem;"><?= formatPKR($totalRevenue) ?></div>
            </div>
        </div>

        <!-- Daily Orders & Monthly Sales Reports -->
        <div class="grid-2" style="margin-bottom: 32px;">
            <div class="form-panel">
                <span class="section-eyebrow">Daily Breakdown</span>
                <h2 style="font-size: 1.65rem; margin-bottom: 14px;">Daily Orders Report</h2>
                <div class="data-table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Orders</th>
                                <th>Revenue (PKR)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($dailyOrdersReport)): ?>
                                <tr><td colspan="3" style="text-align: center; color: var(--ink-muted);">No order records yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($dailyOrdersReport as $dayRow): ?>
                                    <tr>
                                        <td><strong><?= e($dayRow['order_day']) ?></strong></td>
                                        <td><?= (int) $dayRow['order_count'] ?></td>
                                        <td><?= formatPKR($dayRow['day_revenue']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="form-panel">
                <span class="section-eyebrow">Monthly Breakdown</span>
                <h2 style="font-size: 1.65rem; margin-bottom: 14px;">Monthly Sales &amp; Revenue</h2>
                <div class="data-table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th>Orders</th>
                                <th>Sales (PKR)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($monthlySalesReport)): ?>
                                <tr><td colspan="3" style="text-align: center; color: var(--ink-muted);">No monthly sales records yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($monthlySalesReport as $mRow): ?>
                                    <tr>
                                        <td><strong><?= e($mRow['month_label']) ?></strong></td>
                                        <td><?= (int) $mRow['order_count'] ?></td>
                                        <td><?= formatPKR($mRow['month_revenue']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Manage Special Offers -->
        <div class="form-panel">
            <span class="section-eyebrow">Promotions &amp; Featured Dishes</span>
            <h2 style="font-size: 1.65rem; margin-bottom: 14px;">Manage Special Offers</h2>
            <div class="data-table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Dish</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Offer Status</th>
                            <th>Update Offer</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($specialItems as $sp): ?>
                            <tr>
                                <td><strong><?= e($sp['name']) ?></strong></td>
                                <td><?= e($sp['category_name']) ?></td>
                                <td><?= formatPKR($sp['price_pkr']) ?></td>
                                <td>
                                    <?php if ((int) $sp['is_special_offer'] === 1): ?>
                                        <span class="status-pill status-confirmed"><?= e($sp['special_badge'] ?: 'Special Offer') ?></span>
                                    <?php else: ?>
                                        <span style="color: var(--ink-muted); font-size: 0.84rem;">Standard</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" action="dashboard.php" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                                        <input type="hidden" name="admin_action" value="toggle_special_offer">
                                        <input type="hidden" name="item_id" value="<?= (int) $sp['id'] ?>">
                                        <input
                                            type="text"
                                            name="special_badge"
                                            class="form-control"
                                            style="width: 140px; padding: 6px 10px; font-size: 0.82rem;"
                                            placeholder="Badge label"
                                            value="<?= e($sp['special_badge'] ?? 'House Special') ?>"
                                        >
                                        <select name="is_special_offer" class="form-control" style="width: 120px; padding: 6px 10px; font-size: 0.82rem;">
                                            <option value="1" <?= (int) $sp['is_special_offer'] === 1 ? 'selected' : '' ?>>Active Offer</option>
                                            <option value="0" <?= (int) $sp['is_special_offer'] === 0 ? 'selected' : '' ?>>Off</option>
                                        </select>
                                        <button type="submit" class="btn btn-emerald btn-sm">Save</button>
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