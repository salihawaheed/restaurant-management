<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? 'Zayvora | Luxury Multi-Cuisine Restaurant';
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$isAdminArea = str_contains(str_replace('\\', '/', $_SERVER['PHP_SELF'] ?? ''), '/admin/');
$basePath = $isAdminArea ? '../' : '';
$initialCartCount = getSessionCartCount();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e($basePath) ?>assets/css/style.css">
    <script>
        window.APP_CART_SYNC_URL = "<?= e($basePath) ?>order.php?action=sync_cart";
    </script>
</head>
<body>
    <div class="top-utility-bar">
        <div class="container top-utility-inner">
            <div class="top-utility-group">
                <span>Open Daily: <strong>10:00 AM – 12:00 AM (Midnight)</strong></span>
                <span>•</span>
                <span>Cash on Delivery &amp; Table Reservations</span>
            </div>
            <div class="top-utility-group">
                <span>+92 (51) 555-0194</span>
                <span>•</span>
                <span>concierge@zaytoonveranda.pk</span>
            </div>
        </div>
    </div>

    <header class="site-header">
        <div class="container navbar">
            <a href="<?= e($basePath) ?>index.php" class="brand-logo" aria-label="Zaytoon and Veranda Home">
                <span class="brand-mark" aria-hidden="true">Z</span>
                <span class="brand-text-wrap">
                    <span class="brand-title">Zaytoon &amp; Veranda</span>
                    <span class="brand-tagline">Multi-Cuisine Dining &amp; Kitchen</span>
                </span>
            </a>

            <button
                type="button"
                id="mobileMenuToggle"
                class="mobile-menu-toggle"
                aria-label="Toggle Navigation Menu"
                aria-expanded="false"
            >☰</button>

            <nav aria-label="Primary Navigation">
                <ul id="mainNavLinks" class="nav-links">
                    <li><a href="<?= e($basePath) ?>index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Home</a></li>
                    <li><a href="<?= e($basePath) ?>menu.php" class="<?= $currentPage === 'menu.php' ? 'active' : '' ?>">Menu</a></li>
                    <li><a href="<?= e($basePath) ?>order.php" class="<?= $currentPage === 'order.php' ? 'active' : '' ?>">Order Online</a></li>
                    <li><a href="<?= e($basePath) ?>reservation.php" class="<?= $currentPage === 'reservation.php' ? 'active' : '' ?>">Reservations</a></li>
                    <li><a href="<?= e($basePath) ?>services.php" class="<?= $currentPage === 'services.php' ? 'active' : '' ?>">Services</a></li>
                    <li><a href="<?= e($basePath) ?>about.php" class="<?= $currentPage === 'about.php' ? 'active' : '' ?>">About Us</a></li>
                    <li><a href="<?= e($basePath) ?>contact.php" class="<?= $currentPage === 'contact.php' ? 'active' : '' ?>">Contact</a></li>
                    <li><a href="<?= e($basePath) ?>admin/dashboard.php" class="<?= $isAdminArea ? 'active' : '' ?>">Admin Panel</a></li>
                </ul>
            </nav>

            <div class="nav-actions">
                <a href="<?= e($basePath) ?>order.php" class="cart-pill-btn" title="View Order Cart">
                    <span>Cart</span>
                    <span class="cart-badge-count" data-cart-count><?= $initialCartCount ?></span>
                </a>
                <a href="<?= e($basePath) ?>reservation.php" class="btn btn-primary btn-sm nav-reserve-btn">Book Table</a>
            </div>
        </div>
    </header>