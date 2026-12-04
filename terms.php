<?php
declare(strict_types=1);

$pageTitle = 'Terms & Conditions | Zayvora Multi-Cuisine Restaurant';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <span class="section-eyebrow" style="color: var(--champagne);">Service Guidelines</span>
        <h1>Terms &amp; Conditions</h1>
        <p>
            Please review our guidelines for browsing the menu, placing online Cash on Delivery food orders, and booking dining tables at Zaytoon &amp; Veranda.
        </p>
        <div class="breadcrumb-trail">
            <a href="index.php">Home</a>
            <span>/</span>
            <span>Terms &amp; Conditions</span>
        </div>
    </div>
</section>

<section class="section-padding bg-ivory">
    <div class="container" style="max-width: 960px;">
        <div class="form-panel" style="padding: 40px;">
            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; padding-bottom: 18px; margin-bottom: 28px; border-bottom: 1px solid var(--border-soft);">
                <span class="section-eyebrow" style="margin: 0;">Guest Service Terms</span>
                <span style="font-size: 0.85rem; color: var(--ink-muted);">Last Updated: January 1, <?= date('Y') ?></span>
            </div>

            <!-- 1. Introduction -->
            <article style="margin-bottom: 26px;">
                <h2 style="font-size: 1.7rem; margin-bottom: 8px;">1. Introduction</h2>
                <p style="color: var(--ink-muted); margin: 0;">
                    Welcome to <strong>Zaytoon &amp; Veranda</strong>. By accessing our website, exploring our 70-item multi-cuisine menu, placing an online delivery order, or reserving a dining table, you agree to comply with the terms and conditions outlined below.
                </p>
            </article>

            <!-- 2. Website Usage -->
            <article style="margin-bottom: 26px;">
                <h2 style="font-size: 1.7rem; margin-bottom: 8px;">2. Website Usage</h2>
                <p style="color: var(--ink-muted); margin: 0;">
                    This platform is provided for personal dining inquiries, menu browsing, food ordering, and table bookings. Users must submit accurate contact details and refrain from submitting false reservations, fraudulent orders, or disruptive automated requests.
                </p>
            </article>

            <!-- 3. Food Ordering Terms -->
            <article style="margin-bottom: 26px;">
                <h2 style="font-size: 1.7rem; margin-bottom: 8px;">3. Food Ordering Terms</h2>
                <p style="color: var(--ink-muted); margin: 0;">
                    All menu items across our seven categories (Pakistani Food, Chinese Food, Italian Food, Desserts, Drinks, Coffee, and Tea) are freshly prepared upon order confirmation. Once placed, your order receives a unique tracking code and progresses through six transparent statuses: <em>Pending, Confirmed, Preparing, Out for Delivery, Delivered,</em> or <em>Cancelled</em>.
                </p>
            </article>

            <!-- 4. Payment Terms -->
            <article style="margin-bottom: 26px;">
                <h2 style="font-size: 1.7rem; margin-bottom: 8px;">4. Payment Terms</h2>
                <p style="color: var(--ink-muted); margin: 0;">
                    All dish prices and delivery charges are listed clearly in <strong>Pakistani Rupees (PKR)</strong>. Online delivery orders are settled via <strong>Cash on Delivery (COD)</strong> upon arrival at your doorstep. Please keep the exact order total ready in PKR to ensure a smooth handoff.
                </p>
            </article>

            <!-- 5. Delivery Policy -->
            <article style="margin-bottom: 26px;">
                <h2 style="font-size: 1.7rem; margin-bottom: 8px;">5. Delivery Policy</h2>
                <p style="color: var(--ink-muted); margin: 0;">
                    Home delivery operates daily during restaurant service hours from <strong>10:00 AM to 12:00 AM (Midnight)</strong>. Estimated delivery times depend on kitchen volume, weather, and distance from our F-7 Markaz kitchen. A standard delivery fee is displayed clearly in your order summary prior to checkout.
                </p>
            </article>

            <!-- 6. Reservation Policy -->
            <article style="margin-bottom: 26px;">
                <h2 style="font-size: 1.7rem; margin-bottom: 8px;">6. Reservation Policy</h2>
                <p style="color: var(--ink-muted); margin: 0;">
                    Online table reservations are accepted exclusively within operating hours (<strong>10:00 AM – 12:00 AM</strong>). Our booking engine checks live MySQL table availability and prevents overlapping bookings for the same table. We kindly hold reserved tables for up to 20 minutes past the scheduled arrival time.
                </p>
            </article>

            <!-- 7. Cancellation Policy -->
            <article style="margin-bottom: 26px;">
                <h2 style="font-size: 1.7rem; margin-bottom: 8px;">7. Cancellation Policy</h2>
                <p style="color: var(--ink-muted); margin: 0;">
                    To cancel or modify an online food order before kitchen preparation begins, or to release a reserved dining table, please call our hospitality desk immediately at <strong>+92 (51) 555-0194</strong> with your order or reservation reference code.
                </p>
            </article>

            <!-- 8. Customer Responsibilities -->
            <article style="padding: 22px; background-color: var(--cream); border-radius: var(--radius-md); border: 1px solid var(--border-soft);">
                <h2 style="font-size: 1.65rem; margin-bottom: 8px;">8. Customer Responsibilities</h2>
                <p style="color: var(--ink-muted); margin: 0;">
                    Customers are responsible for providing a reachable phone number, a complete and accurate delivery address, and clear allergen or dietary notes in their order or reservation form so our culinary team can serve you safely and promptly.
                </p>
            </article>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>