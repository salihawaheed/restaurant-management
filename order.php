<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Karachi');
require_once __DIR__ . '/config/database.php';

/**
 * Normalizes raw cart items against authoritative MySQL menu_items prices.
 *
 * @param array<int, mixed> $rawItems
 * @return array<int, array<string, mixed>>
 */
function normalizeCartFromDB(PDO $pdo, array $rawItems): array
{
    $requestedQtyById = [];
    foreach ($rawItems as $entry) {
        if (!is_array($entry)) {
            continue;
        }
        $id = isset($entry['id']) ? (int) $entry['id'] : 0;
        $qty = isset($entry['quantity']) ? (int) $entry['quantity'] : 0;
        if ($id > 0 && $qty > 0) {
            $requestedQtyById[$id] = ($requestedQtyById[$id] ?? 0) + min($qty, 50);
        }
    }

    if (empty($requestedQtyById)) {
        return [];
    }

    $ids = array_keys($requestedQtyById);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare(
        "SELECT m.id, m.name, m.price_pkr, m.image_url, m.is_available, c.name AS category_name
         FROM menu_items m
         INNER JOIN categories c ON m.category_id = c.id
         WHERE m.id IN ($placeholders)"
    );
    $stmt->execute($ids);
    $rows = $stmt->fetchAll();

    $normalized = [];
    foreach ($rows as $row) {
        if ((int) $row['is_available'] !== 1) {
            continue;
        }
        $id = (int) $row['id'];
        $qty = $requestedQtyById[$id] ?? 1;
        $price = (float) $row['price_pkr'];
        $normalized[] = [
            'id'       => $id,
            'name'     => (string) $row['name'],
            'price'    => $price,
            'image'    => (string) $row['image_url'],
            'category' => (string) $row['category_name'],
            'quantity' => $qty,
            'line_total' => round($price * $qty, 2),
        ];
    }

    return $normalized;
}

// Handle AJAX cart sync from JavaScript
if (($_GET['action'] ?? '') === 'sync_cart' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=UTF-8');
    $payload = json_decode(file_get_contents('php://input') ?: '{}', true);
    $items = is_array($payload['items'] ?? null) ? $payload['items'] : [];
    $cleanCart = normalizeCartFromDB($pdo, $items);
    $_SESSION['cart'] = $cleanCart;

    $totalQty = 0;
    foreach ($cleanCart as $cItem) {
        $totalQty += (int) $cItem['quantity'];
    }

    echo json_encode([
        'ok' => true,
        'count' => $totalQty,
        'items' => $cleanCart,
    ]);
    exit;
}

$pageTitle = 'Online Food Ordering & Cart | Zayvora';
require_once __DIR__ . '/includes/header.php';

$deliveryFeePkr = 250.00;
$orderSuccess = null;
$orderErrors = [];
$clearClientCart = false;

$checkoutInput = [
    'customer_name'    => '',
    'phone'            => '',
    'email'            => '',
    'delivery_address' => '',
    'notes'            => '',
];

// Handle Place Order submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'place_order') {
    $checkoutInput['customer_name']    = trim((string) ($_POST['customer_name'] ?? ''));
    $checkoutInput['phone']            = trim((string) ($_POST['phone'] ?? ''));
    $checkoutInput['email']            = trim((string) ($_POST['email'] ?? ''));
    $checkoutInput['delivery_address'] = trim((string) ($_POST['delivery_address'] ?? ''));
    $checkoutInput['notes']            = trim((string) ($_POST['notes'] ?? ''));

    $submittedCartJson = (string) ($_POST['cart_payload'] ?? '');
    $decodedCart = json_decode($submittedCartJson, true);
    if (!is_array($decodedCart) || empty($decodedCart)) {
        $decodedCart = $_SESSION['cart'] ?? [];
    }

    $verifiedCart = normalizeCartFromDB($pdo, is_array($decodedCart) ? $decodedCart : []);

    if ($checkoutInput['customer_name'] === '' || mb_strlen($checkoutInput['customer_name']) < 2) {
        $orderErrors[] = 'Please enter your full name.';
    }
    if ($checkoutInput['phone'] === '' || mb_strlen($checkoutInput['phone']) < 7) {
        $orderErrors[] = 'Please enter a valid mobile or landline phone number.';
    }
    if ($checkoutInput['email'] !== '' && !filter_var($checkoutInput['email'], FILTER_VALIDATE_EMAIL)) {
        $orderErrors[] = 'Please enter a valid email address or leave email blank.';
    }
    if ($checkoutInput['delivery_address'] === '' || mb_strlen($checkoutInput['delivery_address']) < 8) {
        $orderErrors[] = 'Please provide a complete delivery address (house/flat, street, sector/area).';
    }
    if (empty($verifiedCart)) {
        $orderErrors[] = 'Your order cart is empty. Please add at least one dish from the menu before placing an order.';
    }

    if (empty($orderErrors)) {
        $subtotal = 0.0;
        foreach ($verifiedCart as $item) {
            $subtotal += (float) $item['line_total'];
        }
        $subtotal = round($subtotal, 2);
        $grandTotal = round($subtotal + $deliveryFeePkr, 2);
        $orderCode = generateReferenceCode('ORD');
        $lookupEmail = $checkoutInput['email'] !== ''
            ? $checkoutInput['email']
            : ('guest+' . preg_replace('/\D+/', '', $checkoutInput['phone']) . '@zaytoonveranda.local');

        try {
            $pdo->beginTransaction();

            // Check if customer already exists by phone or email
            $findCustStmt = $pdo->prepare('SELECT id, delivery_address FROM customers WHERE phone = :phone OR email = :email ORDER BY id DESC LIMIT 1');
            $findCustStmt->execute([
                ':phone' => $checkoutInput['phone'],
                ':email' => $lookupEmail,
            ]);
            $existingCustomer = $findCustStmt->fetch();

            if ($existingCustomer) {
                $customerId = (int) $existingCustomer['id'];
                $updCustStmt = $pdo->prepare(
                    'UPDATE customers
                     SET full_name = :full_name, phone = :phone, delivery_address = :delivery_address
                     WHERE id = :id'
                );
                $updCustStmt->execute([
                    ':full_name'        => $checkoutInput['customer_name'],
                    ':phone'            => $checkoutInput['phone'],
                    ':delivery_address' => $checkoutInput['delivery_address'],
                    ':id'               => $customerId,
                ]);
            } else {
                $insCustStmt = $pdo->prepare(
                    'INSERT INTO customers (full_name, email, phone, delivery_address)
                     VALUES (:full_name, :email, :phone, :delivery_address)'
                );
                $insCustStmt->execute([
                    ':full_name'        => $checkoutInput['customer_name'],
                    ':email'            => $lookupEmail,
                    ':phone'            => $checkoutInput['phone'],
                    ':delivery_address' => $checkoutInput['delivery_address'],
                ]);
                $customerId = (int) $pdo->lastInsertId();
            }

            // Insert order record (Cash on Delivery, initial status: Pending)
            $insOrderStmt = $pdo->prepare(
                'INSERT INTO orders (
                    order_code, customer_id, delivery_address, subtotal_pkr,
                    delivery_fee_pkr, total_pkr, payment_method, order_status, notes
                 ) VALUES (
                    :order_code, :customer_id, :delivery_address, :subtotal_pkr,
                    :delivery_fee_pkr, :total_pkr, :payment_method, :order_status, :notes
                 )'
            );
            $insOrderStmt->execute([
                ':order_code'       => $orderCode,
                ':customer_id'      => $customerId,
                ':delivery_address' => $checkoutInput['delivery_address'],
                ':subtotal_pkr'     => $subtotal,
                ':delivery_fee_pkr' => $deliveryFeePkr,
                ':total_pkr'        => $grandTotal,
                ':payment_method'   => 'Cash on Delivery',
                ':order_status'     => 'Pending',
                ':notes'            => $checkoutInput['notes'] !== '' ? $checkoutInput['notes'] : null,
            ]);
            $orderId = (int) $pdo->lastInsertId();

            // Insert order items
            $insItemStmt = $pdo->prepare(
                'INSERT INTO order_items (order_id, menu_item_id, item_name, unit_price_pkr, quantity, line_total_pkr)
                 VALUES (:order_id, :menu_item_id, :item_name, :unit_price_pkr, :quantity, :line_total_pkr)'
            );
            foreach ($verifiedCart as $item) {
                $insItemStmt->execute([
                    ':order_id'       => $orderId,
                    ':menu_item_id'   => (int) $item['id'],
                    ':item_name'      => (string) $item['name'],
                    ':unit_price_pkr' => (float) $item['price'],
                    ':quantity'       => (int) $item['quantity'],
                    ':line_total_pkr' => (float) $item['line_total'],
                ]);
            }

            // Insert Cash on Delivery payment row
            $insPayStmt = $pdo->prepare(
                'INSERT INTO payments (order_id, payment_method, amount_pkr, payment_status, transaction_ref)
                 VALUES (:order_id, :payment_method, :amount_pkr, :payment_status, :transaction_ref)'
            );
            $insPayStmt->execute([
                ':order_id'       => $orderId,
                ':payment_method' => 'Cash on Delivery',
                ':amount_pkr'     => $grandTotal,
                ':payment_status' => 'Pending',
                ':transaction_ref'=> 'COD-' . $orderCode,
            ]);

            $pdo->commit();

            $_SESSION['cart'] = [];
            $clearClientCart = true;
            $orderSuccess = [
                'order_code'       => $orderCode,
                'customer_name'    => $checkoutInput['customer_name'],
                'phone'            => $checkoutInput['phone'],
                'delivery_address' => $checkoutInput['delivery_address'],
                'subtotal_pkr'     => $subtotal,
                'delivery_fee_pkr' => $deliveryFeePkr,
                'total_pkr'        => $grandTotal,
                'payment_method'   => 'Cash on Delivery',
                'order_status'     => 'Pending',
                'items'            => $verifiedCart,
            ];
            $checkoutInput = [
                'customer_name'    => '',
                'phone'            => '',
                'email'            => '',
                'delivery_address' => '',
                'notes'            => '',
            ];
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Order Placement Error: ' . $e->getMessage());
            $orderErrors[] = 'Could not save your order due to a database error. Please try again.';
        }
    }
}

// Handle Order Status Tracking lookup
$trackedOrders = [];
$trackQuery = trim((string) ($_GET['track_code'] ?? ''));
$trackError = '';

if ($trackQuery !== '') {
    $trackStmt = $pdo->prepare(
        'SELECT o.id, o.order_code, o.delivery_address, o.subtotal_pkr, o.delivery_fee_pkr,
                o.total_pkr, o.payment_method, o.order_status, o.created_at,
                c.full_name, c.phone
         FROM orders o
         INNER JOIN customers c ON o.customer_id = c.id
         WHERE o.order_code = :code OR c.phone = :phone
         ORDER BY o.created_at DESC
         LIMIT 5'
    );
    $trackStmt->execute([
        ':code'  => strtoupper($trackQuery),
        ':phone' => $trackQuery,
    ]);
    $trackedOrders = $trackStmt->fetchAll();
    if (empty($trackedOrders)) {
        $trackError = 'No orders found matching "' . $trackQuery . '". Check your order code (e.g., ORD-20261203-1234) or phone number.';
    }
}

// Recent orders list for convenient academic demo & tracking
$recentOrdersStmt = $pdo->query(
    'SELECT o.order_code, o.total_pkr, o.payment_method, o.order_status, o.created_at, c.full_name
     FROM orders o
     INNER JOIN customers c ON o.customer_id = c.id
     ORDER BY o.id DESC
     LIMIT 6'
);
$recentOrders = $recentOrdersStmt->fetchAll();
?>

<style>
    .order-layout {
        display: grid;
        grid-template-columns: 1.25fr 0.95fr;
        gap: 30px;
        align-items: start;
    }

    .cart-item-row {
        display: grid;
        grid-template-columns: 68px 1fr auto;
        gap: 14px;
        align-items: center;
        padding: 14px 0;
        border-bottom: 1px solid var(--border-soft);
    }

    .cart-item-row:last-child {
        border-bottom: none;
    }

    .cart-thumb {
        width: 68px;
        height: 68px;
        border-radius: var(--radius-sm);
        object-fit: cover;
        background-color: var(--champagne);
    }

    .qty-stepper {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background-color: var(--cream);
        border: 1px solid var(--champagne-dark);
        border-radius: var(--radius-pill);
        padding: 3px 8px;
    }

    .qty-btn {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        border: none;
        background-color: var(--emerald-deep);
        color: var(--ivory);
        font-weight: 700;
        cursor: pointer;
        line-height: 1;
    }

    .qty-btn:hover {
        background-color: var(--terracotta);
    }

    .summary-line {
        display: flex;
        justify-content: space-between;
        margin-bottom: 10px;
        font-size: 0.94rem;
        color: var(--ink-muted);
    }

    .summary-total-line {
        display: flex;
        justify-content: space-between;
        padding-top: 14px;
        margin-top: 10px;
        border-top: 2px solid var(--champagne-dark);
        font-size: 1.15rem;
        font-weight: 700;
        color: var(--emerald-deep);
    }

    .status-pipeline {
        display: grid;
        grid-template-columns: repeat(6, 1fr);
        gap: 8px;
        margin-top: 16px;
    }

    .pipeline-step {
        background-color: var(--cream);
        border: 1px solid var(--border-soft);
        border-radius: var(--radius-sm);
        padding: 10px 8px;
        text-align: center;
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--ink-muted);
    }

    .pipeline-step.active {
        background-color: var(--emerald-deep);
        color: var(--ivory);
        border-color: var(--emerald-deep);
    }

    @media (max-width: 980px) {
        .order-layout {
            grid-template-columns: 1fr;
        }
        .status-pipeline {
            grid-template-columns: repeat(2, 1fr);
        }
    }
</style>

<section class="page-banner">
    <div class="container">
        <span class="section-eyebrow" style="color: var(--champagne);">Doorstep Delivery • Cash on Delivery</span>
        <h1>Shopping Cart &amp; Food Delivery</h1>
        <p>
            Review your selected dishes, adjust quantities, enter your delivery address, and place your Cash on Delivery order in PKR.
        </p>
        <div class="breadcrumb-trail">
            <a href="index.php">Home</a>
            <span>/</span>
            <a href="menu.php">Menu</a>
            <span>/</span>
            <span>Order Online</span>
        </div>
    </div>
</section>

<section class="section-padding bg-cream">
    <div class="container">
        <?php if ($orderSuccess !== null): ?>
            <div class="form-panel" style="margin-bottom: 34px; border-left: 5px solid var(--emerald-deep);">
                <span class="section-eyebrow">Order Confirmed &amp; Saved</span>
                <h2 style="font-size: 2rem; margin-bottom: 8px;">
                    Thank You, <?= e($orderSuccess['customer_name']) ?>! Your Order is Placed.
                </h2>
                <p style="color: var(--ink-muted); margin-bottom: 16px;">
                    Reference Code: <strong style="color: var(--emerald-deep); font-size: 1.05rem;"><?= e($orderSuccess['order_code']) ?></strong>
                    &nbsp;|&nbsp; Payment Method: <strong><?= e($orderSuccess['payment_method']) ?></strong>
                    &nbsp;|&nbsp; Current Status: <span class="status-pill <?= e(getOrderStatusBadgeClass($orderSuccess['order_status'])) ?>"><?= e($orderSuccess['order_status']) ?></span>
                </p>

                <div class="data-table-wrap" style="margin-bottom: 16px;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Dish</th>
                                <th>Unit Price</th>
                                <th>Quantity</th>
                                <th>Line Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orderSuccess['items'] as $orderedItem): ?>
                                <tr>
                                    <td><strong><?= e($orderedItem['name']) ?></strong></td>
                                    <td><?= formatPKR($orderedItem['price']) ?></td>
                                    <td><?= (int) $orderedItem['quantity'] ?></td>
                                    <td><?= formatPKR($orderedItem['line_total']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px;">
                    <div style="font-size: 0.94rem; color: var(--ink-dark);">
                        <strong>Delivery Address:</strong> <?= e($orderSuccess['delivery_address']) ?><br>
                        <strong>Total Payable (Cash on Delivery):</strong> <span style="color: var(--terracotta); font-weight: 700;"><?= formatPKR($orderSuccess['total_pkr']) ?></span>
                    </div>
                    <a href="order.php?track_code=<?= urlencode($orderSuccess['order_code']) ?>" class="btn btn-emerald btn-sm">Track Order Status</a>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($orderErrors)): ?>
            <div class="alert alert-error" role="alert">
                <strong>Unable to place order:</strong>
                <ul style="margin: 6px 0 0 18px; padding: 0;">
                    <?php foreach ($orderErrors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="order-layout">
            <!-- Left Column: Interactive Shopping Cart -->
            <div class="form-panel">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 12px;">
                    <div>
                        <span class="section-eyebrow" style="margin-bottom: 2px;">Your Selection</span>
                        <h2 style="font-size: 1.9rem; margin: 0;">Shopping Cart</h2>
                    </div>
                    <a href="menu.php" class="btn btn-outline-emerald btn-sm">+ Add More Dishes</a>
                </div>

                <div id="emptyCartNotice" style="display: none; text-align: center; padding: 36px 16px; background: var(--cream); border-radius: var(--radius-md); border: 1px dashed var(--champagne-dark);">
                    <h3 style="font-size: 1.45rem; margin-bottom: 8px;">Your Cart is Currently Empty</h3>
                    <p style="color: var(--ink-muted); font-size: 0.92rem; margin-bottom: 18px;">
                        Browse our 70 dishes across Pakistani, Chinese, Italian, Desserts, Drinks, Coffee, and Tea categories to add items.
                    </p>
                    <a href="menu.php" class="btn btn-primary btn-sm">Explore Menu</a>
                </div>

                <div id="cartItemsContainer"></div>

                <div id="cartSummaryBox" style="margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--border-soft);">
                    <div class="summary-line">
                        <span>Items Subtotal</span>
                        <strong id="cartSubtotalDisplay">PKR 0.00</strong>
                    </div>
                    <div class="summary-line">
                        <span>Delivery Fee (Standard Doorstep)</span>
                        <strong id="cartDeliveryFeeDisplay"><?= formatPKR($deliveryFeePkr) ?></strong>
                    </div>
                    <div class="summary-line">
                        <span>Payment Method</span>
                        <strong style="color: var(--emerald-deep);">Cash on Delivery (PKR)</strong>
                    </div>
                    <div class="summary-total-line">
                        <span>Total Payable</span>
                        <span id="cartGrandTotalDisplay"><?= formatPKR($deliveryFeePkr) ?></span>
                    </div>
                </div>
            </div>

            <!-- Right Column: Delivery Details & Cash on Delivery Checkout Form -->
            <div class="form-panel">
                <span class="section-eyebrow">Express Checkout</span>
                <h2 style="font-size: 1.9rem; margin-bottom: 8px;">Delivery Details</h2>
                <p style="color: var(--ink-muted); font-size: 0.9rem; margin-bottom: 20px;">
                    Pay in cash when your order arrives. No sign-up or login required.
                </p>

                <form method="POST" action="order.php" id="placeOrderForm" data-validate="true" novalidate>
                    <input type="hidden" name="form_action" value="place_order">
                    <input type="hidden" name="cart_payload" id="cartPayloadInput" value="[]">

                    <div class="form-group">
                        <label for="order_customer_name">Customer Name *</label>
                        <input
                            type="text"
                            id="order_customer_name"
                            name="customer_name"
                            class="form-control"
                            placeholder="e.g., Hina Mansoor"
                            value="<?= e($checkoutInput['customer_name']) ?>"
                            required
                        >
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="order_phone">Phone Number *</label>
                            <input
                                type="tel"
                                id="order_phone"
                                name="phone"
                                class="form-control"
                                placeholder="e.g., +92 321 5550199"
                                value="<?= e($checkoutInput['phone']) ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="order_email">Email (Optional)</label>
                            <input
                                type="email"
                                id="order_email"
                                name="email"
                                class="form-control"
                                placeholder="e.g., hina@example.com"
                                value="<?= e($checkoutInput['email']) ?>"
                            >
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="order_delivery_address">Delivery Address *</label>
                        <textarea
                            id="order_delivery_address"
                            name="delivery_address"
                            class="form-control"
                            style="min-height: 86px;"
                            placeholder="House/Apartment number, street, sector/locality, landmarks..."
                            required
                        ><?= e($checkoutInput['delivery_address']) ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="order_notes">Kitchen / Delivery Notes (Optional)</label>
                        <input
                            type="text"
                            id="order_notes"
                            name="notes"
                            class="form-control"
                            placeholder="e.g., Extra raita, less spicy, call upon arrival"
                            value="<?= e($checkoutInput['notes']) ?>"
                        >
                    </div>

                    <button type="submit" id="submitOrderBtn" class="btn btn-primary" style="width: 100%;">
                        Place Order (Cash on Delivery)
                    </button>
                </form>
            </div>
        </div>

        <!-- Order Status Tracking Section -->
        <div class="form-panel" style="margin-top: 44px;">
            <span class="section-eyebrow">Live Order Tracker</span>
            <h2 style="font-size: 2rem; margin-bottom: 8px;">Track Your Order Status</h2>
            <p style="color: var(--ink-muted); font-size: 0.92rem; margin-bottom: 18px;">
                Enter your Order Reference Code (e.g., <code>ORD-...</code>) or phone number to check real-time kitchen and delivery progress.
            </p>

            <form method="GET" action="order.php" style="display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 20px;">
                <input
                    type="text"
                    name="track_code"
                    class="form-control"
                    style="max-width: 380px;"
                    placeholder="Enter Order Code or Phone Number"
                    value="<?= e($trackQuery) ?>"
                >
                <button type="submit" class="btn btn-emerald">Track Order</button>
                <?php if ($trackQuery !== ''): ?>
                    <a href="order.php" class="btn btn-outline-emerald">Clear</a>
                <?php endif; ?>
            </form>

            <?php if ($trackError !== ''): ?>
                <div class="alert alert-error"><?= e($trackError) ?></div>
            <?php endif; ?>

            <?php foreach ($trackedOrders as $tOrder): ?>
                <?php
                $statuses = getOrderStatuses();
                $currentIdx = array_search($tOrder['order_status'], $statuses, true);
                ?>
                <div style="background: var(--ivory); border: 1px solid var(--border-soft); border-radius: var(--radius-md); padding: 20px; margin-bottom: 18px;">
                    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px;">
                        <div>
                            <strong style="font-size: 1.1rem; color: var(--emerald-deep);"><?= e($tOrder['order_code']) ?></strong>
                            <span style="color: var(--ink-muted); font-size: 0.9rem;"> — <?= e($tOrder['full_name']) ?> (<?= e($tOrder['phone']) ?>)</span>
                        </div>
                        <div>
                            <span class="status-pill <?= e(getOrderStatusBadgeClass($tOrder['order_status'])) ?>"><?= e($tOrder['order_status']) ?></span>
                            <strong style="margin-left: 10px; color: var(--terracotta);"><?= formatPKR($tOrder['total_pkr']) ?></strong>
                        </div>
                    </div>

                    <div class="status-pipeline">
                        <?php foreach ($statuses as $idx => $st): ?>
                            <?php $isActive = ($tOrder['order_status'] !== 'Cancelled' && $currentIdx !== false && $idx <= $currentIdx) || ($tOrder['order_status'] === $st); ?>
                            <div class="pipeline-step <?= $isActive ? 'active' : '' ?>">
                                <?= e($st) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (!empty($recentOrders)): ?>
                <h3 style="font-size: 1.35rem; margin: 22px 0 12px;">Recent Orders in System</h3>
                <div class="data-table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Order Code</th>
                                <th>Customer</th>
                                <th>Total (PKR)</th>
                                <th>Payment</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentOrders as $rOrd): ?>
                                <tr>
                                    <td><strong><?= e($rOrd['order_code']) ?></strong></td>
                                    <td><?= e($rOrd['full_name']) ?></td>
                                    <td><?= formatPKR($rOrd['total_pkr']) ?></td>
                                    <td><?= e($rOrd['payment_method']) ?></td>
                                    <td><span class="status-pill <?= e(getOrderStatusBadgeClass($rOrd['order_status'])) ?>"><?= e($rOrd['order_status']) ?></span></td>
                                    <td>
                                        <a href="order.php?track_code=<?= urlencode($rOrd['order_code']) ?>" class="btn btn-outline-emerald btn-sm">Inspect</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<script>
(function () {
    const DELIVERY_FEE = <?= json_encode($deliveryFeePkr) ?>;
    const CLEAR_CART_ON_LOAD = <?= $clearClientCart ? 'true' : 'false' ?>;

    function renderCartPage() {
        const container = document.getElementById('cartItemsContainer');
        const emptyNotice = document.getElementById('emptyCartNotice');
        const summaryBox = document.getElementById('cartSummaryBox');
        const subtotalEl = document.getElementById('cartSubtotalDisplay');
        const grandTotalEl = document.getElementById('cartGrandTotalDisplay');
        const payloadInput = document.getElementById('cartPayloadInput');
        const submitBtn = document.getElementById('submitOrderBtn');

        if (!container || !window.RestaurantCart) return;

        const cart = window.RestaurantCart.get();
        if (payloadInput) {
            payloadInput.value = JSON.stringify(cart);
        }

        if (!cart.length) {
            container.innerHTML = '';
            if (emptyNotice) emptyNotice.style.display = 'block';
            if (summaryBox) summaryBox.style.display = 'none';
            if (submitBtn) submitBtn.disabled = true;
            return;
        }

        if (emptyNotice) emptyNotice.style.display = 'none';
        if (summaryBox) summaryBox.style.display = 'block';
        if (submitBtn) submitBtn.disabled = false;

        let subtotal = 0;
        container.innerHTML = cart.map((item) => {
            const qty = Math.max(1, parseInt(item.quantity, 10) || 1);
            const price = Number(item.price) || 0;
            const lineTotal = price * qty;
            subtotal += lineTotal;

            const safeImg = item.image || 'https://images.unsplash.com/photo-1563379091339-03b21ab4a4f8?auto=format&fit=crop&w=400&q=80';
            return `
                <div class="cart-item-row">
                    <img src="${safeImg.replace(/"/g, '&quot;')}" alt="${String(item.name).replace(/"/g, '&quot;')}" class="cart-thumb">
                    <div>
                        <strong style="font-size: 1rem; color: var(--emerald-deep); display: block;">${String(item.name).replace(/</g, '&lt;')}</strong>
                        <span style="font-size: 0.82rem; color: var(--ink-muted);">Unit: ${window.RestaurantCart.formatPKR(price)}</span>
                        <div style="margin-top: 8px; display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                            <div class="qty-stepper">
                                <button type="button" class="qty-btn js-qty-dec" data-id="${item.id}" aria-label="Decrease quantity">&minus;</button>
                                <span style="min-width: 22px; text-align: center; font-weight: 700; font-size: 0.9rem;">${qty}</span>
                                <button type="button" class="qty-btn js-qty-inc" data-id="${item.id}" aria-label="Increase quantity">+</button>
                            </div>
                            <button type="button" class="btn btn-sm" style="background: transparent; color: var(--terracotta); padding: 4px 8px; border: none;" data-remove-id="${item.id}">
                                Remove
                            </button>
                        </div>
                    </div>
                    <div style="text-align: right; font-weight: 700; color: var(--terracotta);">
                        ${window.RestaurantCart.formatPKR(lineTotal)}
                    </div>
                </div>
            `;
        }).join('');

        if (subtotalEl) subtotalEl.textContent = window.RestaurantCart.formatPKR(subtotal);
        if (grandTotalEl) grandTotalEl.textContent = window.RestaurantCart.formatPKR(subtotal + DELIVERY_FEE);
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (CLEAR_CART_ON_LOAD && window.RestaurantCart) {
            window.RestaurantCart.save([]);
        }
        renderCartPage();

        const container = document.getElementById('cartItemsContainer');
        if (!container) return;

        container.addEventListener('click', function (event) {
            const decBtn = event.target.closest('.js-qty-dec');
            const incBtn = event.target.closest('.js-qty-inc');
            const remBtn = event.target.closest('[data-remove-id]');

            if (decBtn) {
                const id = Number(decBtn.getAttribute('data-id'));
                const current = window.RestaurantCart.get().find((i) => Number(i.id) === id);
                if (current) {
                    window.RestaurantCart.updateQty(id, (parseInt(current.quantity, 10) || 1) - 1);
                    renderCartPage();
                }
            } else if (incBtn) {
                const id = Number(incBtn.getAttribute('data-id'));
                const current = window.RestaurantCart.get().find((i) => Number(i.id) === id);
                if (current) {
                    window.RestaurantCart.updateQty(id, (parseInt(current.quantity, 10) || 1) + 1);
                    renderCartPage();
                }
            } else if (remBtn) {
                const id = Number(remBtn.getAttribute('data-remove-id'));
                window.RestaurantCart.remove(id);
                renderCartPage();
                window.RestaurantCart.showToast('Item removed from cart.');
            }
        });

        const orderForm = document.getElementById('placeOrderForm');
        if (orderForm) {
            orderForm.addEventListener('submit', function () {
                const payloadInput = document.getElementById('cartPayloadInput');
                if (payloadInput && window.RestaurantCart) {
                    payloadInput.value = JSON.stringify(window.RestaurantCart.get());
                }
            });
        }
    });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>