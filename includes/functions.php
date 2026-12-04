<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Karachi');

require_once __DIR__ . '/../config/database.php';

/**
 * Escapes output safely for HTML rendering.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Formats numeric values as Pakistani Rupees (PKR).
 */
function formatPKR(float|int|string $amount): string
{
    return 'PKR ' . number_format((float) $amount, 2);
}

/**
 * Generates a readable unique code such as ORD-20261203-4821.
 */
function generateReferenceCode(string $prefix): string
{
    $datePart = date('Ymd');
    $randPart = random_int(1000, 9999);
    return strtoupper($prefix) . '-' . $datePart . '-' . $randPart;
}

/**
 * Validates whether a booking time (HH:MM or HH:MM:SS) falls within
 * restaurant operating hours: 10:00 AM (10:00) through 12:00 AM midnight (00:00).
 * Note: 23:59 is the latest slot before midnight rollover; 00:00 is allowed as midnight closing slot.
 */
function isWithinOpeningHours(string $timeStr): bool
{
    $timeStr = trim($timeStr);
    if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)(:[0-5]\d)?$/', $timeStr, $matches)) {
        return false;
    }

    $hour = (int) $matches[1];
    $minute = (int) $matches[2];
    $totalMinutes = ($hour * 60) + $minute;

    // 10:00 AM = 600 minutes; 23:59 = 1439 minutes; 00:00 (Midnight) = 0 minutes
    if ($totalMinutes === 0) {
        return true;
    }

    return ($totalMinutes >= 600 && $totalMinutes <= 1439);
}

/**
 * Returns a CSS badge class for an order status.
 */
function getOrderStatusBadgeClass(string $status): string
{
    return match ($status) {
        'Pending'          => 'status-pending',
        'Confirmed'        => 'status-confirmed',
        'Preparing'        => 'status-preparing',
        'Out for Delivery' => 'status-out-for-delivery',
        'Delivered'        => 'status-delivered',
        'Cancelled'        => 'status-cancelled',
        default            => 'status-pending',
    };
}

/**
 * Returns all valid order status options.
 *
 * @return string[]
 */
function getOrderStatuses(): array
{
    return [
        'Pending',
        'Confirmed',
        'Preparing',
        'Out for Delivery',
        'Delivered',
        'Cancelled',
    ];
}

/**
 * Fetches all categories ordered by display_order.
 *
 * @return array<int, array<string, mixed>>
 */
function getAllCategories(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT id, name, slug, description, display_order FROM categories ORDER BY display_order ASC, id ASC');
    return $stmt->fetchAll();
}

/**
 * Fetches all menu items joined with their category details.
 *
 * @return array<int, array<string, mixed>>
 */
function getAllMenuItems(PDO $pdo): array
{
    $sql = 'SELECT m.id, m.category_id, m.name, m.description, m.price_pkr, m.image_url,
                   m.is_popular, m.is_special_offer, m.special_badge, m.is_available,
                   c.name AS category_name, c.slug AS category_slug
            FROM menu_items m
            INNER JOIN categories c ON m.category_id = c.id
            ORDER BY c.display_order ASC, m.id ASC';
    $stmt = $pdo->query($sql);
    return $stmt->fetchAll();
}

/**
 * Calculates total items currently stored in session cart.
 */
function getSessionCartCount(): int
{
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return 0;
    }
    $count = 0;
    foreach ($_SESSION['cart'] as $item) {
        $count += max(0, (int) ($item['quantity'] ?? 0));
    }
    return $count;
}